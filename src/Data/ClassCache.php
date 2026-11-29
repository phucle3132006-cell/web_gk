<?php
declare(strict_types=1);

final class ClassCache
{
    private ?Redis $redis = null;

    public function __construct()
    {
        if (getenv('REDIS_HOST') && class_exists('Redis')) {
            try {
                $redis = new Redis();
                if (@$redis->connect(getenv('REDIS_HOST'), 6379, 0.5, null, 0, 0.5)) {
                    $this->redis = $redis;
                }
            } catch (RedisException $error) {
                error_log('Redis unavailable: ' . $error->getMessage());
            }
        }
    }

    public function remember(int $classId, callable $load): array
    {
        $key = "class:$classId:all";
        try {
            $value = $this->redis?->get($key);
            if (is_string($value)) {
                $rows = json_decode($value, true);
                if (is_array($rows)) {
                    error_log("class announcements cache hit: $classId");
                    return $rows;
                }
            }
        } catch (RedisException $error) {
            error_log('Redis read failed: ' . $error->getMessage());
        }
        $rows = $load();
        try {
            $this->redis?->setex($key, 30, json_encode($rows, JSON_THROW_ON_ERROR));
            if ($this->redis) {
                error_log("class announcements cache miss: $classId");
            }
        } catch (RedisException $error) {
            error_log('Redis write failed: ' . $error->getMessage());
        }
        return $rows;
    }

    public function forget(int $classId): void
    {
        try {
            $this->redis?->del("class:$classId:all");
        } catch (RedisException $error) {
            error_log('Redis invalidation failed: ' . $error->getMessage());
        }
    }
}
