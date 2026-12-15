<?php
declare(strict_types=1);
/**
 * WebSocket 长连接示例
 * 用法：QQ_APP_ID=xxx QQ_APP_SECRET=yyy php examples/websocket.php
 */

require dirname(__DIR__) . '/autoload.php';

use QQBot\Client;
use QQBot\Constant\Event;
use QQBot\Constant\Intent;
use QQBot\Message\MessageBuilder;
use QQBot\WebSocket\WebSocketClient;

$appId = (string) getenv('QQ_APP_ID');
$appSecret = (string) getenv('QQ_APP_SECRET');
if ($appId === '' || $appSecret === '') {
    fwrite(STDERR, "请设置 QQ_APP_ID / QQ_APP_SECRET 环境变量\n");
    exit(1);
}

$client = new Client($appId, $appSecret);

$ws = new WebSocketClient(
    $client,
    Intent::combine(Intent::PUBLIC_GUILD_MESSAGES, Intent::GROUP_AND_C2C_EVENT),
    [0, 1],
    ['logger' => function ($level, $msg) {
        echo "[$level] $msg\n";
    }]
);

$ws->on(Event::C2C_MESSAGE_CREATE, function ($d) use ($client) {
    $openid = $d['author']['id'] ?? '';
    echo "收到单聊: " . ($d['content'] ?? '') . "\n";
    $client->message->sendC2C($openid, MessageBuilder::text('pong', $d['id'], 1));
});

$ws->on(Event::READY, function ($d) {
    echo "机器人已就绪: " . ($d['user']['username'] ?? '') . "\n";
});

echo "启动 WebSocket 监听，Ctrl+C 退出\n";
$ws->run();
