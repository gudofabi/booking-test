<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class EventCacheService
{
    public const VERSION_KEY = 'events:index:version';

    public function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    public function cacheKey(array $filters = []): string
    {
        $payload = json_encode($filters, JSON_THROW_ON_ERROR);

        return sprintf('events:index:v%d:%s', $this->version(), md5($payload));
    }

    public function bumpVersion(): void
    {
        if (! Cache::has(self::VERSION_KEY)) {
            Cache::forever(self::VERSION_KEY, 1);
        }

        Cache::increment(self::VERSION_KEY);
    }
}
