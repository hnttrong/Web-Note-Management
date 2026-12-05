<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'avatar_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function getDisplayNameAttribute(): string
    {
        return (string) ($this->attributes['name'] ?? '');
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class);
    }

    public function sharedNotes(): HasMany
    {
        return $this->hasMany(NoteShare::class, 'shared_with');
    }

    public function sharedBy(): HasMany
    {
        return $this->hasMany(NoteShare::class, 'shared_by');
    }

    public function noteLocks(): HasMany
    {
        return $this->hasMany(NoteLock::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
