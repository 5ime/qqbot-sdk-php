<?php
declare(strict_types=1);

namespace QQBot\Cache;

/**
 * 进程内数组缓存。CLI 常驻进程（WebSocket）适用；
 * 传统 PHP-FPM 每请求结束即失效，生产环境建议注入 Redis 实现。
 */
class ArrayCache implements CacheInterface
{
    private $store = [];

    public function get(string $key)
    {
        if (!array_key_exists($key, $this->store)) {
            return null;
        }
        $item = $this->store[$key];
        if ($item['expires'] !== 0 && $item['expires'] < time()) {
            unset($this->store[$key]);
            return null;
        }
        return $item['value'];
    }

    public function set(string $key, $value, int $ttl): void
    {
        $this->store[$key] = [
            'value' => $value,
            'expires' => $ttl > 0 ? time() + $ttl : 0,
        ];
    }

    public function delete(string $key): void
    {
        unset($this->store[$key]);
    }
}
