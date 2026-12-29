<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_CREATOR = 'creator';

    /**
     * 'role' SENGAJA tidak dimasukkan ke $fillable supaya tidak bisa
     * diisi lewat mass assignment dari request (mencegah privilege escalation).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isCreator(): bool
    {
        return $this->role === self::ROLE_CREATOR;
    }

    /**
     * Relasi many-to-many: koleksi media milik pengguna (pivot media_user).
     */
    public function media()
    {
        return $this->belongsToMany(Media::class)
            ->withPivot('status')
            ->withTimestamps();
    }

    // ---- JWTSubject ----

    /** Nilai klaim "sub" di payload token = primary key user. */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /** Klaim tambahan di payload token. */
    public function getJWTCustomClaims(): array
    {
        return ['role' => $this->role];
    }
}
