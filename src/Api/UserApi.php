<?php
declare(strict_types=1);

namespace QQBot\Api;

/** 机器人自身信息与用户信息 */
class UserApi extends AbstractApi
{
    /** 获取机器人详情 (GET /users/@me) */
    public function getMe(): array
    {
        return $this->request('GET', '/users/@me') ?? [];
    }

    /** 获取机器人加入的频道列表 (GET /users/@me/guilds) */
    public function getMyGuilds(): array
    {
        return $this->request('GET', '/users/@me/guilds') ?? [];
    }

    /** 获取用户基本信息 (GET /v2/users/{user_openid}/info) */
    public function getUserInfo(string $userOpenid): array
    {
        return $this->request('GET', "/v2/users/{$this->encode($userOpenid)}/info") ?? [];
    }

    /** 生成机器人分享链接 (POST /v2/generate_url_link) */
    public function generateUrlLink(array $params = []): array
    {
        return $this->request('POST', '/v2/generate_url_link', [], $params) ?? [];
    }

    // ---------- 频道私信 ----------

    /**
     * 创建私信会话（机器人需与用户有共同频道）
     * @param string $recipientId 接收方用户 ID
     */
    public function createDms(string $recipientId): array
    {
        return $this->request('POST', '/users/@me/dms', [], ['recipient_id' => $recipientId]) ?? [];
    }
}
