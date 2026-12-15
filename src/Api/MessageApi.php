<?php
declare(strict_types=1);

namespace QQBot\Api;

/**
 * 消息收发：单聊、群聊、频道、私信、撤回、流式消息。
 */
class MessageApi extends AbstractApi
{
    // ---------- 单聊 ----------

    /** 发送单聊消息 (POST /v2/users/{user_openid}/messages) */
    public function sendC2C(string $userOpenid, array $message): array
    {
        return $this->request('POST', "/v2/users/{$this->encode($userOpenid)}/messages", [], $message) ?? [];
    }

    /** 发送单聊文本消息（便捷方法） */
    public function sendC2CText(string $userOpenid, string $text, string $msgId = null, int $msgSeq = null): array
    {
        return $this->sendC2C($userOpenid, \QQBot\Message\MessageBuilder::text($text, $msgId, $msgSeq));
    }

    /** 流式发送单聊消息 (POST /v2/users/{user_openid}/stream_messages) */
    public function sendStream(string $userOpenid, array $message): array
    {
        return $this->request('POST', "/v2/users/{$this->encode($userOpenid)}/stream_messages", [], $message) ?? [];
    }

    /** 撤回单聊消息 (DELETE /v2/users/{user_openid}/messages/{message_id}) */
    public function recallC2C(string $userOpenid, string $messageId)
    {
        return $this->request('DELETE', "/v2/users/{$this->encode($userOpenid)}/messages/{$this->encode($messageId)}");
    }

    // ---------- 群聊 ----------

    /** 发送群聊消息 (POST /v2/groups/{group_openid}/messages) */
    public function sendGroup(string $groupOpenid, array $message): array
    {
        return $this->request('POST', "/v2/groups/{$this->encode($groupOpenid)}/messages", [], $message) ?? [];
    }

    /** 发送群聊文本消息（便捷方法） */
    public function sendGroupText(string $groupOpenid, string $text, string $msgId = null, int $msgSeq = null): array
    {
        return $this->sendGroup($groupOpenid, \QQBot\Message\MessageBuilder::text($text, $msgId, $msgSeq));
    }

    /** 撤回群聊消息 (DELETE /v2/groups/{group_openid}/messages/{message_id}) */
    public function recallGroup(string $groupOpenid, string $messageId)
    {
        return $this->request('DELETE', "/v2/groups/{$this->encode($groupOpenid)}/messages/{$this->encode($messageId)}");
    }

    // ---------- 频道 ----------

    /** 发送子频道消息 (POST /channels/{channel_id}/messages) */
    public function sendChannel(string $channelId, string $content, string $msgId = null): array
    {
        $body = ['content' => $content];
        if ($msgId !== null) {
            $body['msg_id'] = $msgId;
        }
        return $this->request('POST', "/channels/{$this->encode($channelId)}/messages", [], $body) ?? [];
    }

    /** 发送频道私信（公域 DM）(POST /channels/{channel_id}/messages，dms 场景) */
    public function sendDms(string $guildId, string $content, string $msgId = null): array
    {
        $body = ['content' => $content];
        if ($msgId !== null) {
            $body['msg_id'] = $msgId;
        }
        return $this->request('POST', "/dms/{$this->encode($guildId)}/messages", [], $body) ?? [];
    }

    /** 撤回频道消息 (DELETE /channels/{channel_id}/messages/{message_id}) */
    public function recallChannel(string $channelId, string $messageId)
    {
        return $this->request('DELETE', "/channels/{$this->encode($channelId)}/messages/{$this->encode($messageId)}");
    }

    /** 撤回频道私信消息 (DELETE /dms/{guild_id}/messages/{message_id}) */
    public function recallDms(string $guildId, string $messageId)
    {
        return $this->request('DELETE', "/dms/{$this->encode($guildId)}/messages/{$this->encode($messageId)}");
    }
}
