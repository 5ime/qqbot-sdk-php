<?php
declare(strict_types=1);

namespace QQBot;

use QQBot\Auth\AccessToken;
use QQBot\Cache\CacheInterface;
use QQBot\Exception\ApiException;
use QQBot\Http\HttpClient;
use QQBot\Http\Response;

/**
 * QQ 机器人 SDK 主客户端。
 *
 * 用法：
 *   $client = new Client($appId, $appSecret);
 *   $client->message->sendC2C($openid, '你好');
 *
 * 各业务模块通过属性访问：user / message / group / guild / channel /
 * interaction / file / media / gateway / menu / panel。
 */
class Client
{
    /** @var HttpClient */
    private $http;

    /** @var AccessToken */
    private $accessToken;

    /** @var array 已实例化的 API 模块 */
    private $apis = [];

    /** @var array 模块类名映射 */
    private static $apiMap = [
        'user' => Api\UserApi::class,
        'message' => Api\MessageApi::class,
        'group' => Api\GroupApi::class,
        'guild' => Api\GuildApi::class,
        'channel' => Api\ChannelApi::class,
        'interaction' => Api\InteractionApi::class,
        'file' => Api\FileApi::class,
        'media' => Api\MediaApi::class,
        'gateway' => Api\GatewayApi::class,
        'menu' => Api\MenuApi::class,
        'panel' => Api\PanelApi::class,
    ];

    public function __construct(string $appId, string $appSecret, array $options = [])
    {
        $cache = $options['cache'] ?? null;
        if ($cache !== null && !$cache instanceof CacheInterface) {
            throw new \InvalidArgumentException('cache 必须实现 QQBot\\Cache\\CacheInterface');
        }

        $this->http = new HttpClient($options);
        $this->accessToken = new AccessToken(
            $appId,
            $appSecret,
            $this->http,
            $cache,
            (int) ($options['refresh_ahead'] ?? 60)
        );

        // 让传输层自动带上鉴权头
        $this->http->setAuthResolver(function () {
            return $this->accessToken->getAuthorization();
        });
    }

    public function getHttpClient(): HttpClient
    {
        return $this->http;
    }

    public function getAccessToken(): AccessToken
    {
        return $this->accessToken;
    }

    /**
     * 魔术访问业务模块，例如 $client->message。
     */
    public function __get(string $name)
    {
        if (isset(self::$apiMap[$name])) {
            if (!isset($this->apis[$name])) {
                $class = self::$apiMap[$name];
                $this->apis[$name] = new $class($this);
            }
            return $this->apis[$name];
        }
        throw new \InvalidArgumentException('未知的 API 模块: ' . $name);
    }

    /**
     * 发起 API 请求并检查业务错误码。
     *
     * @throws ApiException
     */
    public function api(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        array $headers = []
    ): Response {
        $response = $this->http->request($method, $path, $query, $body, $headers, true);
        $this->checkBusinessError($response);
        return $response;
    }

    /**
     * 平台业务错误检查。
     * 成功时响应体直接是业务数据；失败时含 err_code / code 与 message。
     *
     * @throws ApiException
     */
    public function checkBusinessError(Response $response): void
    {
        $data = $response->getData();
        if (!is_array($data)) {
            return;
        }

        $errCode = $data['err_code'] ?? $data['code'] ?? 0;
        if ($errCode === 0 || $errCode === '0' || $errCode === null) {
            return;
        }

        // 201/202 异步成功也会带错误体，交给调用方判断，这里不抛
        if ($response->getStatusCode() === 201 || $response->getStatusCode() === 202) {
            return;
        }

        throw new ApiException(
            (string) ($data['message'] ?? 'API 业务错误'),
            (int) $errCode,
            (string) ($data['trace_id'] ?? $response->getTraceId() ?? ''),
            null,
            $data
        );
    }
}
