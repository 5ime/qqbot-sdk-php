<?php
declare(strict_types=1);

namespace QQBot\Api;

/** WSS 接入点 */
class GatewayApi extends AbstractApi
{
    /** 获取通用 WSS 接入点 (GET /gateway) */
    public function getUrl(): array
    {
        return $this->request('GET', '/gateway') ?? [];
    }

    /** 获取带分片建议的 WSS 接入点 (GET /gateway/bot) */
    public function getBotUrl(): array
    {
        return $this->request('GET', '/gateway/bot') ?? [];
    }
}
