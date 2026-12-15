<?php
declare(strict_types=1);

namespace QQBot\Api;

use QQBot\Client;
use QQBot\Http\Response;

abstract class AbstractApi
{
    /** @var Client */
    protected $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    /**
     * @return array|null 成功时返回解析后的业务数据
     */
    protected function request(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        array $headers = []
    ) {
        $response = $this->client->api($method, $path, $query, $body, $headers);
        return $response->getData();
    }

    protected function requestResponse(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        array $headers = []
    ): Response {
        return $this->client->api($method, $path, $query, $body, $headers);
    }

    /** 路径参数编码 */
    protected function encode($value): string
    {
        return rawurlencode((string) $value);
    }
}
