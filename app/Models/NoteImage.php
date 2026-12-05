<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoteImage extends Model
{
    protected $fillable = [
        'name',
        'path',
        'mime',
    ];

    protected $hidden = [
        'path',
    ];
}
