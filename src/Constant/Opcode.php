<?php
declare(strict_types=1);

namespace QQBot\Constant;

final class Opcode
{
    const DISPATCH = 0;            // 服务端推送事件
    const HEARTBEAT = 1;           // 心跳
    const IDENTIFY = 2;            // 鉴权
    const RESUME = 6;              // 恢复会话
    const RECONNECT = 7;           // 服务端要求重连
    const INVALID_SESSION = 9;     // session 无效
    const HELLO = 10;              // 连接建立后服务端首包
    const HEARTBEAT_ACK = 11;      // 心跳确认
    const HTTP_CALLBACK_ACK = 12;  // Webhook 模式回包
    const CALLBACK_VALIDATION = 13;// 回调地址验证
}
