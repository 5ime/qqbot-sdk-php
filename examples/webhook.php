<?php
declare(strict_types=1);
/**
 * Webhook 回调示例（配合 PHP 内置服务器或任意框架）
 * 用法：
 *   QQ_BOT_SECRET=xxx QQ_APP_ID=yyy QQ_APP_SECRET=zzz php -S 0.0.0.0:8080 examples/webhook.php
 * 然后把 http://你的域名:8080/ 配到开放平台的回调地址。
 */

require dirname(__DIR__) . '/autoload.php';

use QQBot\Client;
use QQBot\Constant\Event;
use QQBot\Exception\SignatureException;
use QQBot\Message\MessageBuilder;
use QQBot\Webhook\WebhookHandler;

$botSecret = (string) getenv('QQ_BOT_SECRET');
$appId = (string) getenv('QQ_APP_ID');
$appSecret = (string) getenv('QQ_APP_SECRET');
if ($botSecret === '' || $appId === '' || $appSecret === '') {
    fwrite(STDERR, "请设置 QQ_BOT_SECRET / QQ_APP_ID / QQ_APP_SECRET 环境变量\n");
    exit(1);
}

$client = new Client($appId, $appSecret);
$handler = new WebhookHandler($botSecret);

$handler->on(Event::C2C_MESSAGE_CREATE, function ($d) use ($client) {
    $openid = $d['author']['id'] ?? '';
    $content = $d['content'] ?? '';
    // 用事件的 id 被动回复（60 分钟内、每条消息最多 4 次）
    $client->message->sendC2C(
        $openid,
        MessageBuilder::text('你说：' . $content, $d['id'], 1)
    );
});

$handler->on(Event::GROUP_AT_MESSAGE_CREATE, function ($d) use ($client) {
    $groupOpenid = $d['group_openid'] ?? '';
    $content = $d['content'] ?? '';
    $client->message->sendGroup(
        $groupOpenid,
        MessageBuilder::text('收到：' . $content, $d['id'], 1)
    );
});

// 原始 body 不要改动，签名校验依赖原始字节
$rawBody = file_get_contents('php://input');
$headers = getallheaders();

try {
    echo $handler->handle($rawBody, $headers);
} catch (SignatureException $e) {
    http_response_code(401);
    echo 'signature error: ' . $e->getMessage();
}
