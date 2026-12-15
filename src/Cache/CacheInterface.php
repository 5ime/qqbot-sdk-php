<?php
declare(strict_types=1);

namespace QQBot\Cache;

/**
 * 极简缓存接口，仅用于缓存 access_token。
 * 可实现它对接 Redis / APCu / 文件缓存等。
 */
interface CacheInterface
{
    /**
     * @param string $key
     * @return mixed 未命中返回 null
     */
    public function get(string $key);

    /**
     * @param string $key
     * @param mixed  $value
     * @param int    $ttl 秒
     */
    public function set(string $key, $value, int $ttl): void;

    public function delete(string $key): void;
}
