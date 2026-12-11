<?php

declare(strict_types=1);

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'bio', 'avatar', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token', 'email_normalized'];

    protected string $guard_name = 'web';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (string $email) => $this->getConnection()->getDriverName() === 'pgsql'
            ? ['email' => self::normalizeEmail($email)]
            : ['email' => self::normalizeEmail($email), 'email_normalized' => self::normalizeEmail($email)]);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->checkPermissionTo('Access:Panel');
    }
}
