<?php
declare(strict_types=1);
/**
 * 发送消息示例
 * 用法：QQ_APP_ID=xxx QQ_APP_SECRET=yyy QQ_OPENID=zzz php examples/send_message.php
 */

require dirname(__DIR__) . '/autoload.php';

use QQBot\Client;
use QQBot\Message\MessageBuilder;

$appId = (string) getenv('QQ_APP_ID');
$appSecret = (string) getenv('QQ_APP_SECRET');
$userOpenid = (string) getenv('QQ_OPENID');
if ($appId === '' || $appSecret === '' || $userOpenid === '') {
    fwrite(STDERR, "请设置 QQ_APP_ID / QQ_APP_SECRET / QQ_OPENID 环境变量\n");
    exit(1);
}

$client = new Client($appId, $appSecret);

try {
    // 主动发送文本
    $result = $client->message->sendC2CText($userOpenid, '你好，我是 QQ 机器人');
    echo "发送成功: " . json_encode($result, JSON_UNESCAPED_UNICODE) . "\n";

    // Markdown + 按钮
    $keyboard = MessageBuilder::keyboard([
        [
            ['id' => 'btn_help', 'label' => '帮助', 'action_type' => 1, 'data' => 'help', 'style' => 1],
        ],
    ]);
    $client->message->sendC2C(
        $userOpenid,
        MessageBuilder::markdown('## 欢迎\n点下面的按钮', null, null, $keyboard)
    );

    // 被动回复（收到事件后用 d.id 作为 msg_id）
    // $client->message->sendC2C($userOpenid, MessageBuilder::text('收到', $eventId, 1));
} catch (\QQBot\Exception\QQBotException $e) {
    echo "错误: " . $e->getMessage() . "\n";
    if ($e instanceof \QQBot\Exception\ApiException) {
        echo "err_code={$e->getErrCode()} trace_id={$e->getTraceId()}\n";
    }
}
