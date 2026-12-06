<?php

namespace App\Models;

use App\Queries\TourCards;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $primaryKey = 'booking_id';

    public $timestamps = false;

    protected $fillable = ['tour_id'];

    protected function status(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            (bool) $this->checking => ['label' => 'Подтверждена', 'tone' => 'active'],
            TourCards::isBookable($this) => ['label' => 'Ожидает подтверждения', 'tone' => 'waiting'],
            default => ['label' => 'Тур недоступен', 'tone' => 'muted'],
        });
    }

    public function canBeConfirmed(): bool
    {
        return ! $this->checking && TourCards::isBookable($this);
    }
}
