<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class TravelFormsTest extends TestCase
{
    public function test_catalog_rejects_past_and_reversed_departure_ranges(): void
    {
        $this->travelTo(now('Asia/Tomsk')->setDate(2026, 12, 6)->setTime(12, 0));

        $this->get('/tours.html?departure_from=2024-12-01')->assertUnprocessable();
        $this->get('/tours.html?departure_to=2024-12-01')->assertUnprocessable();
        $this->get('/tours.html?departure_from=2026-12-20&departure_to=2026-12-10')->assertUnprocessable();
    }

    public function test_admin_cannot_save_a_past_departure(): void
    {
        $this->travelTo(now('Asia/Tomsk')->setDate(2026, 12, 6)->setTime(12, 0));
        DB::statement('CREATE TABLE tour_categories (category_id INTEGER PRIMARY KEY)');
        DB::table('tour_categories')->insert(['category_id' => 1]);
        $this->actingAs($this->user(User::ADMIN_ROLE))
            ->post('/admin/tours', [
                'category_id' => 1,
                'departure_date' => '2024-12-01',
            ])->assertSessionHasErrors(['departure_date' => 'Дата вылета не может быть раньше сегодняшнего дня.']);
    }

    public function test_passport_types_and_dates_are_checked_when_saving(): void
    {
        $this->travelTo(now('Asia/Tomsk')->setDate(2026, 12, 6)->setTime(12, 0));
        DB::statement('CREATE TABLE user_documents (document_id INTEGER PRIMARY KEY, user_id INTEGER, document_type TEXT, series TEXT, number TEXT, issued_at TEXT, expires_at TEXT)');
        $this->actingAs($this->user(User::CUSTOMER_ROLE));
        $passport = [
            'document_type' => 'Паспорт РФ',
            'series' => '01 23',
            'number' => '001234',
            'issued_at' => '2024-03-15',
        ];
        $this->post('/documents', $passport + ['user_id' => 999])->assertStatus(303);
        $this->assertDatabaseHas('user_documents', ['user_id' => 1, 'series' => '0123', 'number' => '001234']);

        $foreign = ['document_type' => 'Загранпаспорт РФ', 'series' => '05', 'number' => '0123456'];
        $this->post('/documents', $foreign + ['expires_at' => '2023-01-01', 'issued_at' => '2024-03-15'])
            ->assertUnprocessable()->assertSee('Дата окончания действия не может быть раньше даты выдачи.');
        $this->post('/documents', array_replace($foreign, ['series' => '123', 'issued_at' => '2027-01-01']))
            ->assertUnprocessable()->assertSee('Дата выдачи не может быть позже сегодняшнего дня.')
            ->assertSee('Требуемое количество цифр в поле «Серия» — 2.');
        $this->post('/documents', array_replace($foreign, ['document_type' => 'Произвольный тип']))
            ->assertUnprocessable()->assertSee('Выбери тип документа из списка.');
        $this->post('/documents', $foreign)->assertStatus(303);
        $this->assertDatabaseCount('user_documents', 2);
        $this->get('/documents.html')->assertOk()
            ->assertSeeInOrder(['Загранпаспорт РФ', 'Паспорт РФ'])
            ->assertSee('class="document-action" href="'.route('documents.edit', 1).'"', false)
            ->assertSee('class="document-action document-action-danger" href="'.route('documents.confirm-delete', 1).'"', false);

        $otherUser = $this->user(User::CUSTOMER_ROLE);
        $otherUser->user_id = 2;
        $this->actingAs($otherUser);
        $this->get('/documents.html')->assertOk()->assertDontSee('001234');
        $this->get('/documents/1/edit')->assertNotFound();
        $this->patch('/documents/1', $foreign)->assertNotFound();
        $this->get('/documents/1/delete')->assertNotFound();
        $this->delete('/documents/1')->assertNotFound();
        $this->assertDatabaseCount('user_documents', 2);
    }

    public function test_booking_sends_one_email_and_rejects_past_departures(): void
    {
        $this->travelTo(now('Asia/Tomsk')->setDate(2026, 12, 6)->setTime(12, 0));
        DB::statement('CREATE TABLE tours (tour_id INTEGER PRIMARY KEY, title TEXT, departure_date TEXT, archived_at TEXT)');
        DB::statement('CREATE TABLE bookings (booking_id INTEGER PRIMARY KEY, user_id INTEGER, tour_id INTEGER, checking INTEGER DEFAULT 0)');
        DB::table('tours')->insert([
            ['title' => 'Тур для проверки', 'departure_date' => '2026-12-06', 'archived_at' => null],
            ['title' => 'Прошедший тур', 'departure_date' => '2026-12-05', 'archived_at' => null],
        ]);
        $this->actingAs($this->user(User::CUSTOMER_ROLE));
        $this->post('/tours/1/booking')->assertStatus(303)->assertSessionHas('booking_status', 'Заявка отправлена.');
        $this->post('/tours/1/booking')->assertStatus(303)->assertSessionHas('booking_status', 'Ты уже подал заявку на этот тур.');
        $this->post('/tours/2/booking')->assertRedirect('/tours/2/booking');
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', ['booking_id' => 1, 'checking' => 0]);

        $messages = Mail::getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages->first()->getOriginalMessage();
        $this->assertSame('client@example.test', $email->getTo()[0]->getAddress());
        $this->assertStringContainsString('заявку №1', $email->getTextBody());
        $this->assertStringContainsString('ожидает подтверждения', $email->getTextBody());
    }

    public function test_mail_transport_failure_keeps_the_booking(): void
    {
        DB::statement('CREATE TABLE tours (tour_id INTEGER PRIMARY KEY, title TEXT, departure_date TEXT, archived_at TEXT)');
        DB::statement('CREATE TABLE bookings (booking_id INTEGER PRIMARY KEY, user_id INTEGER, tour_id INTEGER, checking INTEGER DEFAULT 0)');
        DB::table('tours')->insert(['title' => 'Тур', 'departure_date' => today('Asia/Tomsk')->toDateString()]);
        Exceptions::fake();
        Mail::shouldReceive('raw')->once()->andThrow(new TransportException('Test transport failure'));

        $this->actingAs($this->user(User::CUSTOMER_ROLE))
            ->post('/tours/1/booking')->assertStatus(303)
            ->assertSessionHas('booking_status', 'Заявка отправлена. Письмо не удалось отправить.');
        $this->assertDatabaseCount('bookings', 1);
        Exceptions::assertReported(TransportException::class);
    }

    public function test_admin_booking_page_displays_the_saved_state_and_confirmation_action(): void
    {
        DB::statement('CREATE TABLE users (user_id INTEGER PRIMARY KEY, first_name TEXT, last_name TEXT, email TEXT, phone TEXT)');
        DB::statement('CREATE TABLE tours (tour_id INTEGER PRIMARY KEY, title TEXT, departure_city TEXT, departure_date TEXT, archived_at TEXT)');
        DB::statement('CREATE TABLE bookings (booking_id INTEGER PRIMARY KEY, user_id INTEGER, tour_id INTEGER, checking INTEGER, created_at TEXT)');
        DB::table('users')->insert(['user_id' => 1, 'first_name' => 'Иван']);
        DB::table('tours')->insert(['tour_id' => 1, 'title' => 'Тур', 'departure_date' => today('Asia/Tomsk')->toDateString()]);
        DB::table('bookings')->insert(['booking_id' => 1, 'user_id' => 1, 'tour_id' => 1, 'checking' => 0, 'created_at' => now()]);

        $this->actingAs($this->user(User::ADMIN_ROLE));
        $pending = $this->get('/admin/bookings/1')->assertOk()
            ->assertSee('Ожидает подтверждения')->assertSee('Подтвердить заявку');
        $this->assertStringContainsString('no-store', $pending->headers->get('Cache-Control'));
        $this->patch('/admin/bookings/1')->assertRedirect('/admin/bookings/1');
        $this->get('/admin/bookings/1')->assertOk()
            ->assertSee('Подтверждена')->assertDontSee('Подтвердить заявку');
    }

    private function user(int $role): User
    {
        $user = new User(['role_id' => $role, 'email' => 'client@example.test']);
        $user->user_id = 1;
        $user->password_hash = 'test-hash';

        return $user;
    }
}
