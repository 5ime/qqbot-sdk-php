<?php
declare(strict_types=1);

namespace QQBot\Auth;

use QQBot\Cache\ArrayCache;
use QQBot\Cache\CacheInterface;
use QQBot\Exception\AuthException;
use QQBot\Http\HttpClient;

/**
 * access_token 管理。
 *
 * - 有效期默认 7200 秒，提前 60 秒刷新
 * - 有效期内重复获取会返回相同值，因此缓存是安全的
 * - token 格式为 "QQBot {access_token}"，供 Authorization 头使用
 */
class AccessToken
{
    const TOKEN_PATH = '/app/getAppAccessToken';

    /** @var string */
    private $appId;

    /** @var string */
    private $clientSecret;

    /** @var HttpClient */
    private $http;

    /** @var CacheInterface */
    private $cache;

    /** @var string 缓存键 */
    private $cacheKey;

    /** @var int 提前刷新秒数 */
    private $refreshAhead;

    /** @var string|null 进程内二次缓存 */
    private $memoryToken;

    public function __construct(
        string $appId,
        string $clientSecret,
        HttpClient $http,
        CacheInterface $cache = null,
        int $refreshAhead = 60
    ) {
        $this->appId = $appId;
        $this->clientSecret = $clientSecret;
        $this->http = $http;
        $this->cache = $cache ?? new ArrayCache();
        $this->refreshAhead = $refreshAhead;
        $this->cacheKey = 'qqbot:access_token:' . md5($appId);
    }

    /**
     * 获取 token 字符串（不含 QQBot 前缀）。
     *
     * @param bool $force 强制刷新
     * @throws AuthException
     */
    public function getToken(bool $force = false): string
    {
        if (!$force) {
            if ($this->memoryToken !== null) {
                return $this->memoryToken;
            }
            $cached = $this->cache->get($this->cacheKey);
            if (is_array($cached) && !empty($cached['access_token'])) {
                $this->memoryToken = $cached['access_token'];
                return $this->memoryToken;
            }
        }

        $data = $this->fetchToken();
        $token = (string) $data['access_token'];
        $expiresIn = (int) ($data['expires_in'] ?? 7200);
        $ttl = max(60, $expiresIn - $this->refreshAhead);

        $this->cache->set($this->cacheKey, [
            'access_token' => $token,
            'expires_at' => time() + $expiresIn,
        ], $ttl);

        $this->memoryToken = $token;
        return $token;
    }

    /**
     * 返回可直接放入 Authorization 头的值。
     */
    public function getAuthorization(bool $force = false): string
    {
        return 'QQBot ' . $this->getToken($force);
    }

    /**
     * @throws AuthException
     */
    private function fetchToken(): array
    {
        try {
            $response = $this->http->request(
                'POST',
                self::TOKEN_PATH,
                [],
                [
                    'appId' => $this->appId,
                    'clientSecret' => $this->clientSecret,
                ],
                [],
                false // 获取 token 自身不需要鉴权
            );
        } catch (\Throwable $e) {
            throw new AuthException('获取 access_token 请求失败: ' . $e->getMessage(), 0, $e);
        }

        $data = $response->getData();
        if (!is_array($data)) {
            throw new AuthException('获取 access_token 响应不是合法 JSON: ' . mb_substr($response->getBody(), 0, 300));
        }

        // 注意：该接口业务错误码在 code 字段，HTTP 仍为 200
        if (!empty($data['code'])) {
            throw new AuthException(
                '获取 access_token 失败: ' . ($data['message'] ?? ''),
                (int) $data['code'],
                null,
                $data
            );
        }

        if (empty($data['access_token'])) {
            throw new AuthException('获取 access_token 响应缺少 access_token', 0, null, $data);
        }

        return $data;
    }
}
