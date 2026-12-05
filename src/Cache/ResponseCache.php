<?php

declare(strict_types=1);

namespace Kaveraa\ApiGouv\Cache;

use Psr\SimpleCache\CacheInterface;
use Throwable;

final class ResponseCache
{
    public function __construct(private readonly CacheInterface $cache) {}

    /**
     * @param  callable(): array<mixed>  $fetch
     * @return array<mixed>
     */
    public function remember(string $key, callable $fetch, int $ttl): array
    {
        // The cache is optional: a broken store must not break a call the API can answer.
        try {
            $hit = $this->cache->get($key);
        } catch (Throwable) {
            $hit = null;
        }
        if (is_array($hit)) {
            return $hit;
        }

        $value = $fetch();
        if (self::isEmpty($value)) {
            return $value;
        }

        try {
            $this->cache->set($key, $value, $ttl);
        } catch (Throwable) {
        }

        return $value;
    }

    /**
     * An answer without results is not stored, so a record created a moment ago is found at once.
     *
     * @param  array<mixed>  $value
     */
    private static function isEmpty(array $value): bool
    {
        return $value === [] || ($value['results'] ?? null) === [] || ($value['features'] ?? null) === [];
    }
}
