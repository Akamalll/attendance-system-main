<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN    = 'admin';
    public const ROLE_HELPDESK = 'helpdesk';
    public const ROLE_USER     = 'user';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'divisi',
        'foto',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => false,
    ];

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
            'is_active' => 'boolean',
        ];
    }

    protected function role(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => self::canonicalRole($value),
            set: fn (?string $value) => self::canonicalRole($value)
        );
    }

    public static function canonicalRole(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = Str::lower(trim($value));

        $aliases = [
            'administrator' => self::ROLE_ADMIN,
            'admin' => self::ROLE_ADMIN,
            'koor' => self::ROLE_HELPDESK,
            'helpdesk' => self::ROLE_HELPDESK,
            'ict' => self::ROLE_USER,
            'user' => self::ROLE_USER,
        ];

        return $aliases[$normalized] ?? $normalized;
    }

    public static function displayRole(?string $value): string
    {
        $canonical = self::canonicalRole($value);

        return match ($canonical) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_HELPDESK => 'Helpdesk',
            self::ROLE_USER => 'User',
            default => ucfirst((string) $value),
        };
    }
}
