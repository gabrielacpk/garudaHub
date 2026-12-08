<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    protected $table = 'users';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'client_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'developer_id');
    }

    // Rating yang diterima user ini sebagai developer
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'developer_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isKlien(): bool
    {
        return $this->role === 'klien';
    }

    public function isDeveloper(): bool
    {
        return $this->role === 'developer';
    }
}
