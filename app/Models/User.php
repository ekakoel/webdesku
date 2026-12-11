<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_OPERATOR = 'operator';

    public const ROLE_APARAT = 'aparat';

    public const ROLE_PUBLIC = 'public';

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

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function isOperator(): bool
    {
        return $this->hasRole(self::ROLE_OPERATOR);
    }

    public function isAparat(): bool
    {
        return $this->hasRole(self::ROLE_APARAT);
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->is_active !== false
            && ($this->isSuperAdmin() || in_array($this->role, config('permissions.panel_roles', []), true));
    }

    public function roleLabel(): string
    {
        return config("permissions.roles.{$this->role}", ucfirst((string) $this->role));
    }

    /**
     * Nama yang aman ditampilkan ke pengguna lain. Super admin (developer)
     * selalu disamarkan sebagai "Admin Desa".
     */
    public function getPublicNameAttribute(): string
    {
        return $this->isSuperAdmin() ? 'Admin Desa' : (string) $this->name;
    }

    /**
     * Role yang boleh diberikan oleh $actor melalui Manajemen User.
     *
     * @return array<string, string> role => label
     */
    public static function assignableRolesFor(self $actor): array
    {
        $roles = [self::ROLE_ADMIN, self::ROLE_OPERATOR, self::ROLE_APARAT];

        if ($actor->isSuperAdmin()) {
            array_unshift($roles, self::ROLE_SUPER_ADMIN);
        }

        return collect($roles)
            ->mapWithKeys(fn (string $role) => [$role => config("permissions.roles.{$role}", $role)])
            ->all();
    }

    /**
     * Super admin tidak terlihat oleh selain super admin.
     */
    public function scopeVisibleTo(Builder $query, self $actor): Builder
    {
        return $actor->isSuperAdmin()
            ? $query
            : $query->where('role', '!=', self::ROLE_SUPER_ADMIN);
    }
}
