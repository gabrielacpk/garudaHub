<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    protected $table = 'projects';

    public $timestamps = false;

    protected $fillable = [
        'client_id',
        'judul',
        'deskripsi',
        'kategori',
        'budget_min',
        'budget_max',
        'batas_lelang',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'budget_min' => 'integer',
            'budget_max' => 'integer',
            'batas_lelang' => 'date:Y-m-d',
            'created_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'project_id');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(Rating::class, 'project_id');
    }

    public function winnerBid(): HasOne
    {
        return $this->hasOne(Bid::class, 'project_id')->where('is_winner', true);
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        $keyword = mb_substr(trim($keyword), 0, 100);
        if ($keyword === '') {
            return $query;
        }

        $like = '%' . addcslashes($keyword, '\\%_') . '%';

        return $query->where(function (Builder $sub) use ($like) {
            $sub->where('judul', 'like', $like)
                ->orWhere('kategori', 'like', $like);
        });
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status === 'terbuka'
            && $this->batas_lelang !== null
            && $this->batas_lelang->format('Y-m-d') >= now()->format('Y-m-d');
    }

    public function getFormattedBudgetAttribute(): string
    {
        return 'Rp ' . number_format($this->budget_min, 0, ',', '.')
            . ' - Rp ' . number_format($this->budget_max, 0, ',', '.');
    }
}
