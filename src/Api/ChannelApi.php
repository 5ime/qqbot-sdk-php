<?php
declare(strict_types=1);

namespace QQBot\Api;

/** 子频道管理：详情、修改、删除、权限、精华消息、日程、语音等 */
class ChannelApi extends AbstractApi
{
    /** 获取子频道详情 */
    public function get(string $channelId): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}") ?? [];
    }

    /** 修改子频道 */
    public function update(string $channelId, array $body): array
    {
        return $this->request('PATCH', "/channels/{$this->encode($channelId)}", [], $body) ?? [];
    }

    /** 删除子频道 */
    public function delete(string $channelId)
    {
        return $this->request('DELETE', "/channels/{$this->encode($channelId)}");
    }

    /** 获取子频道用户权限 */
    public function getPermissions(string $channelId, string $userId): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/members/{$this->encode($userId)}/permissions") ?? [];
    }

    /**
     * 修改子频道用户权限。机器人需被设为管理员。
     * body: ['add' => 权限位字符串, 'remove' => 权限位字符串]；同一位都为 1 时表现为删除。
     * 不支持修改「可管理子频道」权限。
     */
    public function updatePermissions(string $channelId, string $userId, array $body)
    {
        return $this->request('PUT', "/channels/{$this->encode($channelId)}/members/{$this->encode($userId)}/permissions", [], $body);
    }

    /** 获取子频道角色权限 */
    public function getRolePermissions(string $channelId, string $roleId): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/roles/{$this->encode($roleId)}/permissions") ?? [];
    }

    /**
     * 修改子频道身份组权限。机器人需被设为管理员。
     * body: ['add' => 权限位字符串, 'remove' => 权限位字符串]
     */
    public function updateRolePermissions(string $channelId, string $roleId, array $body)
    {
        return $this->request('PUT', "/channels/{$this->encode($channelId)}/roles/{$this->encode($roleId)}/permissions", [], $body);
    }

    /** 添加精华消息 */
    public function addPins(string $channelId, string $messageId)
    {
        return $this->request('PUT', "/channels/{$this->encode($channelId)}/pins/{$this->encode($messageId)}");
    }

    /** 删除精华消息 */
    public function deletePins(string $channelId, string $messageId)
    {
        return $this->request('DELETE', "/channels/{$this->encode($channelId)}/pins/{$this->encode($messageId)}");
    }

    /** 获取精华消息列表 */
    public function getPins(string $channelId): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/pins") ?? [];
    }

    /** 创建日程 */
    public function createSchedule(string $channelId, array $body): array
    {
        return $this->request('POST', "/channels/{$this->encode($channelId)}/schedules", [], $body) ?? [];
    }

    /** 获取日程列表 */
    public function getSchedules(string $channelId): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/schedules") ?? [];
    }

    /** 获取日程详情 */
    public function getSchedule(string $channelId, string $scheduleId): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/schedules/{$this->encode($scheduleId)}") ?? [];
    }

    /** 修改日程 */
    public function updateSchedule(string $channelId, string $scheduleId, array $body): array
    {
        return $this->request('PATCH', "/channels/{$this->encode($channelId)}/schedules/{$this->encode($scheduleId)}", [], $body) ?? [];
    }

    /** 删除日程 */
    public function deleteSchedule(string $channelId, string $scheduleId)
    {
        return $this->request('DELETE', "/channels/{$this->encode($channelId)}/schedules/{$this->encode($scheduleId)}");
    }

    /** 上麦 / 下麦控制 */
    public function controlMic(string $channelId, array $body)
    {
        return $this->request('PUT', "/channels/{$this->encode($channelId)}/mic", [], $body);
    }

    /** 机器人下麦（仅限音频类机器人，需申请权限） */
    public function leaveMic(string $channelId)
    {
        return $this->request('DELETE', "/channels/{$this->encode($channelId)}/mic");
    }

    /** 获取音视频/直播子频道的在线成员数 */
    public function getOnlineNums(string $channelId): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/online_nums") ?? [];
    }

    // ---------- 子频道公告 ----------

    /**
     * 将子频道内某条消息设为公告
     * 官方标注：APP v8.8.65 后不保证兼容，2022-03-15 后废弃，建议改用精华消息
     */
    public function createAnnounce(string $channelId, array $body): array
    {
        return $this->request('POST', "/channels/{$this->encode($channelId)}/announces", [], $body) ?? [];
    }

    /** 删除子频道公告 */
    public function deleteAnnounce(string $channelId, string $messageId): array
    {
        return $this->request('DELETE', "/channels/{$this->encode($channelId)}/announces/{$this->encode($messageId)}") ?? [];
    }

    // ---------- 音频控制（需音频类机器人权限） ----------

    /** 控制子频道音频，body 参照 AudioControl */
    public function controlAudio(string $channelId, array $body)
    {
        return $this->request('POST', "/channels/{$this->encode($channelId)}/audio", [], $body);
    }

    // ---------- 消息表情回应 ----------

    /** 对消息做表情表态。$type 表情类型(1 系统/2 自定义)，$id 表情 ID */
    public function addReaction(string $channelId, string $messageId, int $type, string $emojiId)
    {
        return $this->request('PUT', "/channels/{$this->encode($channelId)}/messages/{$this->encode($messageId)}/reactions/{$type}/{$this->encode($emojiId)}");
    }

    /** 删除自己对消息的表情表态 */
    public function deleteReaction(string $channelId, string $messageId, int $type, string $emojiId)
    {
        return $this->request('DELETE', "/channels/{$this->encode($channelId)}/messages/{$this->encode($messageId)}/reactions/{$type}/{$this->encode($emojiId)}");
    }

    /** 拉取对消息指定表情表态的用户列表 */
    public function getReactionUsers(string $channelId, string $messageId, int $type, string $emojiId, array $query = []): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/messages/{$this->encode($messageId)}/reactions/{$type}/{$this->encode($emojiId)}", $query) ?? [];
    }

    // ---------- 帖子（论坛子频道） ----------

    /** 获取帖子列表 */
    public function getThreads(string $channelId, array $query = []): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/threads", $query) ?? [];
    }

    /** 创建帖子，body 含 title/content/format */
    public function createThread(string $channelId, array $body): array
    {
        return $this->request('PUT', "/channels/{$this->encode($channelId)}/threads", [], $body) ?? [];
    }

    /** 获取帖子详情 */
    public function getThread(string $channelId, string $threadId): array
    {
        return $this->request('GET', "/channels/{$this->encode($channelId)}/threads/{$this->encode($threadId)}") ?? [];
    }

    /** 删除帖子 */
    public function deleteThread(string $channelId, string $threadId)
    {
        return $this->request('DELETE', "/channels/{$this->encode($channelId)}/threads/{$this->encode($threadId)}");
    }
}
