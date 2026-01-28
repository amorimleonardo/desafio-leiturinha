<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportFile extends Model
{
    protected $fillable = [
        'filename',
        'status',
        'started_at',
        'finished_at',
        'error_message',
    ];

    public $timestamps = false;
}