<?php
declare(strict_types=1);

namespace QQBot\Api;

/** QQ 群管理：群信息、成员、公告、黑名单、禁言、入群申请与审批策略 */
class GroupApi extends AbstractApi
{
    // ---------- 群信息 ----------

    /** 获取群基本信息 */
    public function getInfo(string $groupOpenid): array
    {
        return $this->request('GET', "/v2/groups/{$this->encode($groupOpenid)}/info") ?? [];
    }

    /** 获取机器人在群内状态 */
    public function getBotState(string $groupOpenid): array
    {
        return $this->request('GET', "/v2/groups/{$this->encode($groupOpenid)}/bot_state") ?? [];
    }

    /**
     * 查询群公告列表（游标分页）
     * @param array $query ['cursor' => string, 'limit' => int]
     */
    public function getAnnounces(string $groupOpenid, array $query = []): array
    {
        return $this->request('GET', "/v2/groups/{$this->encode($groupOpenid)}/announces", $query) ?? [];
    }

    // ---------- 群成员 ----------

    /** 获取群成员列表 */
    public function getMembers(string $groupOpenid, array $query = []): array
    {
        return $this->request('GET', "/v2/groups/{$this->encode($groupOpenid)}/members", $query) ?? [];
    }

    /** 获取群成员信息 */
    public function getMember(string $groupOpenid, string $memberOpenid): array
    {
        return $this->request('GET', "/v2/groups/{$this->encode($groupOpenid)}/members/{$this->encode($memberOpenid)}") ?? [];
    }

    /** 群成员批量移除 */
    public function batchRemoveMembers(string $groupOpenid, array $memberOpenids): array
    {
        return $this->request('POST', "/v2/groups/{$this->encode($groupOpenid)}/batch_remove_members", [], [
            'member_openids' => $memberOpenids,
        ]) ?? [];
    }

    // ---------- 黑名单 ----------

    /** 群黑名单查询 */
    public function getBlacklist(string $groupOpenid): array
    {
        return $this->request('GET', "/v2/groups/{$this->encode($groupOpenid)}/member_blacklist") ?? [];
    }

    /** 群黑名单操作（添加/移除） */
    public function setBlacklist(string $groupOpenid, array $body): array
    {
        return $this->request('POST', "/v2/groups/{$this->encode($groupOpenid)}/member_blacklist", [], $body) ?? [];
    }

    // ---------- 禁言 ----------

    /** 查询群禁言状态 */
    public function getRestrictChatSetting(string $groupOpenid): array
    {
        return $this->request('GET', "/v2/groups/{$this->encode($groupOpenid)}/restrict_chat_setting") ?? [];
    }

    /** 设置群成员禁言 */
    public function setRestrictChatSetting(string $groupOpenid, array $body): array
    {
        return $this->request('POST', "/v2/groups/{$this->encode($groupOpenid)}/restrict_chat_setting", [], $body) ?? [];
    }

    // ---------- 入群申请 ----------

    /** 入群申请列表拉取 */
    public function getJoinRequestList(string $groupOpenid, array $query = []): array
    {
        return $this->request('GET', "/v2/groups/{$this->encode($groupOpenid)}/join_request_list", $query) ?? [];
    }

    /** 入群申请审批 */
    public function approvalJoinRequest(string $groupOpenid, string $memberOpenid, array $body = []): array
    {
        return $this->request(
            'POST',
            "/v2/groups/{$this->encode($groupOpenid)}/approval_join_request/{$this->encode($memberOpenid)}",
            [],
            $body
        ) ?? [];
    }

    // ---------- 入群自动审批策略 ----------

    /** 查询入群自动审批策略列表 */
    public function getJoinApprovalStrategies(array $query = []): array
    {
        return $this->request('GET', '/v2/groups/join_approval_strategy', $query) ?? [];
    }

    /** 创建入群自动审批策略 */
    public function createJoinApprovalStrategy(array $body): array
    {
        return $this->request('POST', '/v2/groups/join_approval_strategy', [], $body) ?? [];
    }

    /** 修改入群自动审批策略 */
    public function updateJoinApprovalStrategy(string $strategyId, array $body): array
    {
        return $this->request('PATCH', "/v2/groups/join_approval_strategy/{$this->encode($strategyId)}", [], $body) ?? [];
    }

    /** 删除入群自动审批策略 */
    public function deleteJoinApprovalStrategy(string $strategyId)
    {
        return $this->request('DELETE', "/v2/groups/join_approval_strategy/{$this->encode($strategyId)}");
    }

    /** 执行入群自动审批策略 */
    public function executeJoinApprovalStrategy(string $strategyId, array $body = []): array
    {
        return $this->request('POST', "/v2/groups/join_approval_strategy/{$this->encode($strategyId)}/execute", [], $body) ?? [];
    }

    /** 修改入群自动审批策略白名单 */
    public function setJoinApprovalWhitelist(string $strategyId, array $body): array
    {
        return $this->request('POST', "/v2/groups/join_approval_strategy/{$this->encode($strategyId)}/whitelist_users", [], $body) ?? [];
    }
}
