<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Note extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'title',
        'content',
        'version',
    ];

    public function noteLock(): HasOne
    {
        return $this->hasOne(NoteLock::class);
    }

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'pinned_at' => 'datetime',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(NoteImage::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(NoteShare::class);
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'note_label');
    }
}
