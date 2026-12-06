<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserDocument extends Model
{
    protected $primaryKey = 'document_id';

    public $timestamps = false;

    protected $fillable = ['document_type', 'series', 'number', 'issued_at', 'expires_at'];
}
