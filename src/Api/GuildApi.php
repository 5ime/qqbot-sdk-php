<?php
declare(strict_types=1);

namespace QQBot\Api;

/** 频道管理：频道详情、子频道、成员、角色、公告、禁言、日程、精华消息等 */
class GuildApi extends AbstractApi
{
    /** 获取频道详情 */
    public function getGuild(string $guildId): array
    {
        return $this->request('GET', "/guilds/{$this->encode($guildId)}") ?? [];
    }

    /** 获取子频道列表 */
    public function getChannels(string $guildId): array
    {
        return $this->request('GET', "/guilds/{$this->encode($guildId)}/channels") ?? [];
    }

    /** 创建子频道 */
    public function createChannel(string $guildId, array $body): array
    {
        return $this->request('POST', "/guilds/{$this->encode($guildId)}/channels", [], $body) ?? [];
    }

    /** 获取频道成员列表 */
    public function getMembers(string $guildId, array $query = []): array
    {
        return $this->request('GET', "/guilds/{$this->encode($guildId)}/members", $query) ?? [];
    }

    /** 获取指定频道成员 */
    public function getMember(string $guildId, string $userId): array
    {
        return $this->request('GET', "/guilds/{$this->encode($guildId)}/members/{$this->encode($userId)}") ?? [];
    }

    /** 删除频道成员 */
    public function deleteMember(string $guildId, string $userId)
    {
        return $this->request('DELETE', "/guilds/{$this->encode($guildId)}/members/{$this->encode($userId)}");
    }

    /** 获取频道角色列表 */
    public function getRoles(string $guildId): array
    {
        return $this->request('GET', "/guilds/{$this->encode($guildId)}/roles") ?? [];
    }

    /** 创建频道角色 */
    public function createRole(string $guildId, array $body): array
    {
        return $this->request('POST', "/guilds/{$this->encode($guildId)}/roles", [], $body) ?? [];
    }

    /** 修改频道角色 */
    public function updateRole(string $guildId, string $roleId, array $body): array
    {
        return $this->request('PATCH', "/guilds/{$this->encode($guildId)}/roles/{$this->encode($roleId)}", [], $body) ?? [];
    }

    /** 删除频道角色 */
    public function deleteRole(string $guildId, string $roleId)
    {
        return $this->request('DELETE', "/guilds/{$this->encode($guildId)}/roles/{$this->encode($roleId)}");
    }

    /** 赋予成员角色 */
    public function addMemberRole(string $guildId, string $userId, string $roleId)
    {
        return $this->request('PUT', "/guilds/{$this->encode($guildId)}/members/{$this->encode($userId)}/roles/{$this->encode($roleId)}");
    }

    /** 移除成员角色 */
    public function removeMemberRole(string $guildId, string $userId, string $roleId)
    {
        return $this->request('DELETE', "/guilds/{$this->encode($guildId)}/members/{$this->encode($userId)}/roles/{$this->encode($roleId)}");
    }

    /** 创建频道公告 */
    public function createAnnounce(string $guildId, array $body): array
    {
        return $this->request('POST', "/guilds/{$this->encode($guildId)}/announces", [], $body) ?? [];
    }

    /** 删除频道公告 */
    public function deleteAnnounce(string $guildId, string $messageId)
    {
        return $this->request('DELETE', "/guilds/{$this->encode($guildId)}/announces/{$this->encode($messageId)}");
    }

    /** 频道禁言 */
    public function muteGuild(string $guildId, array $body)
    {
        return $this->request('PATCH', "/guilds/{$this->encode($guildId)}/mute", [], $body);
    }

    /** 成员禁言 */
    public function muteMember(string $guildId, string $userId, array $body)
    {
        return $this->request('PATCH', "/guilds/{$this->encode($guildId)}/members/{$this->encode($userId)}/mute", [], $body);
    }

    // ---------- API 权限 ----------

    /** 获取机器人在频道内可使用的 API 权限列表 */
    public function getApiPermissions(string $guildId): array
    {
        return $this->request('GET', "/guilds/{$this->encode($guildId)}/api_permission") ?? [];
    }

    /** 创建 API 接口权限授权链接（每天每频道默认最多 3 条） */
    public function demandApiPermissions(string $guildId, array $body): array
    {
        return $this->request('POST', "/guilds/{$this->encode($guildId)}/api_permission/demand", [], $body) ?? [];
    }

    // ---------- 消息频率设置 ----------

    /** 获取机器人在频道内的消息频率设置 */
    public function getMessageSetting(string $guildId): array
    {
        return $this->request('GET', "/guilds/{$this->encode($guildId)}/message/setting") ?? [];
    }

    // ---------- 身份组成员 ----------

    /**
     * 获取指定身份组下的成员列表（分页）
     * @param array $query ['start_index' => string, 'limit' => int]
     */
    public function getRoleMembers(string $guildId, string $roleId, array $query = []): array
    {
        return $this->request('GET', "/guilds/{$this->encode($guildId)}/roles/{$this->encode($roleId)}/members", $query) ?? [];
    }
}
