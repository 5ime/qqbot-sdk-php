<?php
declare(strict_types=1);

namespace QQBot\Constant;

/**
 * 事件订阅 Intents。按位或组合后传给 WebSocket Identify。
 * 注意：除 GUILDS / PUBLIC_GUILD_MESSAGES / GUILD_MEMBERS 外，
 * 其余 intents 需在开放平台申请权限，否则连接会被拒绝。
 */
final class Intent
{
    const GUILDS = 1 << 0;
    const GUILD_MEMBERS = 1 << 1;
    const GUILD_MESSAGES = 1 << 9;
    const GUILD_MESSAGE_REACTIONS = 1 << 10;
    const DIRECT_MESSAGE = 1 << 12;
    const GROUP_AND_C2C_EVENT = 1 << 25;
    const INTERACTION = 1 << 26;
    const MESSAGE_AUDIT = 1 << 27;
    const FORUMS_EVENT = 1 << 28;
    const AUDIO_ACTION = 1 << 29;
    const PUBLIC_GUILD_MESSAGES = 1 << 30;

    /** 单聊 + 群聊常用组合 */
    const C2C_GROUP = self::GROUP_AND_C2C_EVENT;

    /** 全量默认（公域频道消息 + 群聊单聊 + 互动） */
    const DEFAULT = self::GUILDS
        | self::GUILD_MEMBERS
        | self::PUBLIC_GUILD_MESSAGES
        | self::GROUP_AND_C2C_EVENT
        | self::INTERACTION;

    /**
     * 组合多个 intent。
     * @param int ...$intents
     * @return int
     */
    public static function combine(...$intents): int
    {
        $result = 0;
        foreach ($intents as $intent) {
            $result |= (int) $intent;
        }
        return $result;
    }
}
