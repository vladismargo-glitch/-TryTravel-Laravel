<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ContactTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migration = require database_path('migrations/2026_12_04_002138_create_contact_messages_table.php');
        $migration->up();
    }

    public function test_guest_can_send_message_and_admin_can_read_it(): void
    {
        $fields = [
            'name' => 'Посетитель',
            'email' => 'guest@example.test',
            'message' => 'Подскажите, есть ли туры с вылетом из Томска?',
        ];

        $this->get('/contacts.html')->assertOk()->assertSee('Написать в агентство');
        $this->post('/contacts.html', $fields)->assertStatus(303)
            ->assertRedirect('/contacts.html#agency-contact')->assertSessionHas('contact_status', 'Обращение отправлено.');
        $this->assertDatabaseHas('contact_messages', $fields);

        $this->actingAs($this->accountWithRole(User::ADMIN_ROLE));
        $this->get('/admin/contacts')->assertOk()->assertSee('Посетитель');
        $this->get('/admin/contacts/1')->assertOk()->assertSee($fields['email'])->assertSee($fields['message']);
        $this->get('/admin/contacts/999')->assertNotFound();
    }

    public function test_invalid_fields_are_visible_and_no_message_is_saved(): void
    {
        $this->followingRedirects()->from('/contacts.html')->post('/contacts.html', [
            'name' => ['Имя'],
            'email' => 'неверный адрес',
            'message' => '',
        ])->assertOk()->assertSee('Проверь формат адреса электронной почты.')->assertSee('Напиши сообщение.');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_contact_inbox_is_restricted_to_administrators(): void
    {
        $this->get('/admin/contacts')->assertRedirect('/login.html');
        $this->actingAs($this->accountWithRole(User::CUSTOMER_ROLE));
        $this->get('/admin/contacts')->assertForbidden();
        $this->get('/admin/contacts/1')->assertForbidden();
    }

    private function accountWithRole(int $role): User
    {
        $user = new User(['role_id' => $role]);
        $user->user_id = 1;
        $user->password_hash = 'test-hash';

        return $user;
    }
}
