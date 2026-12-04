<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TourComparisonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('destinations', function (Blueprint $table): void {
            $table->id('destination_id');
            $table->string('country');
            $table->string('name');
        });
        Schema::create('tours', function (Blueprint $table): void {
            $table->id('tour_id');
            $table->unsignedBigInteger('destination_id');
            $table->string('title');
            $table->string('image_url');
            $table->string('departure_city');
            $table->date('departure_date');
            $table->unsignedSmallInteger('nights');
            $table->string('meal_plan');
            $table->decimal('price', 12, 2);
            $table->dateTime('archived_at')->nullable();
        });
        Schema::create('tour_reviews', function (Blueprint $table): void {
            $table->unsignedBigInteger('tour_id');
            $table->unsignedTinyInteger('rating');
            $table->string('status');
        });

        DB::table('destinations')->insert(['destination_id' => 1, 'country' => 'Турция', 'name' => 'Аланья']);
        foreach (['Солнечный берег', 'Песчаный пляж', 'Морской бриз', 'Горный курорт'] as $title) {
            DB::table('tours')->insert([
                'destination_id' => 1,
                'title' => $title,
                'image_url' => 'images/tour.jpg',
                'departure_city' => 'Томск',
                'departure_date' => '2099-12-01',
                'nights' => 7,
                'meal_plan' => 'Завтрак',
                'price' => '52000.00',
            ]);
        }
    }

    public function test_guest_can_add_compare_and_remove_tours(): void
    {
        $catalog = '/tours.html?q=Аланья&sort=price_asc';
        $this->get('/compare-tours.html')->assertOk()->assertSee('Выбери в каталоге');

        $this->from($catalog)->post('/compare-tours/2')
            ->assertRedirect($catalog)->assertSessionHas('tour_comparison', ['2']);
        $this->post('/compare-tours/1')->assertSessionHas('tour_comparison', ['2', '1']);
        $this->get('/compare-tours.html')->assertOk()
            ->assertSeeInOrder(['Песчаный пляж', 'Солнечный берег'])
            ->assertSee('52 000 ₽')->assertSee('Завтрак')->assertSee('01.12.2099');
        $this->delete('/compare-tours/2')->assertSessionHas('tour_comparison', ['1']);
        $this->get('/compare-tours.html')->assertOk()
            ->assertSee('Добавь ещё один тур')->assertDontSee('Песчаный пляж');
    }

    public function test_selection_rejects_duplicates_and_respects_the_limit(): void
    {
        $this->withSession(['tour_comparison' => ['1', '2', '3']]);

        $this->post('/compare-tours/2')->assertSessionHas('comparison_status', 'Этот тур уже в сравнении.');
        $this->post('/compare-tours/4')->assertSessionHas('tour_comparison', ['1', '2', '3'])
            ->assertSessionHas('comparison_status', 'Можно сравнить до трёх туров. Убери один, чтобы добавить другой.');
    }

    public function test_archived_tours_leave_the_selection_and_cannot_be_added(): void
    {
        DB::table('tours')->where('tour_id', 1)->update(['archived_at' => '2026-01-01 00:00:00']);
        $this->withSession(['tour_comparison' => ['1', '2']])
            ->get('/compare-tours.html')->assertOk()->assertSessionHas('tour_comparison', ['2'])
            ->assertSee('Туры, снятые с публикации, убраны из сравнения.')->assertDontSee('Солнечный берег');
        $this->post('/compare-tours/1')->assertNotFound();
        $this->post('/compare-tours/999')->assertNotFound();
    }
}
