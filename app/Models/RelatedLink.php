<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class RelatedLink extends Model
{
    private const NAVIGATION_CACHE_KEY = 'related_links_navigation_v1';

    protected $fillable = [
        'label',
        'url',
        'open_in_new_tab',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'open_in_new_tab' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => self::clearNavigationCache());
        static::deleted(fn () => self::clearNavigationCache());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Tautan aktif untuk dropdown "Tautan Terkait" pada header publik.
     *
     * @return Collection<int, self>
     */
    public static function forNavigation(): Collection
    {
        return Cache::remember(self::NAVIGATION_CACHE_KEY, now()->addMinutes(10), function () {
            if (! Schema::hasTable('related_links')) {
                return collect();
            }

            return self::query()->active()->ordered()->get(['id', 'label', 'url', 'open_in_new_tab']);
        });
    }

    public static function clearNavigationCache(): void
    {
        Cache::forget(self::NAVIGATION_CACHE_KEY);
    }
}
