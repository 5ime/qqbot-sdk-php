# QQ 机器人 PHP SDK

QQ 机器人开放平台 [API v2](https://bot.q.qq.com/wiki/develop/api-v2/) 的 PHP SDK：HTTP OpenAPI、Webhook、WebSocket。零第三方依赖（Ed25519 走 ext-sodium），全项目 `declare(strict_types=1)`。

## 环境要求

PHP >= 8.1（64 位），需启用 curl / json / hash / sodium 四个扩展。

## 安装

直接引源码：

```php
require __DIR__ . '/qqbot-sdk-php/autoload.php';
```

或 Composer（只声明扩展依赖，不装第三方包）：

```bash
composer require 5ime/qqbot-sdk-php
```

## 初始化

```php
use QQBot\Client;

$client = new Client($appId, $appSecret);
```

构造器的全部可选项：

```php
$client = new Client($appId, $appSecret, [
    'timeout'         => 15,   // 请求超时（秒）
    'connect_timeout' => 8,
    'retries'         => 2,    // 网络错误重试次数
    'refresh_ahead'   => 60,   // token 提前刷新秒数
    'cache'           => null, // 多机共享 token 时传 CacheInterface 实现
    'ca_bundle'       => null, // 本机缺 CA 根证书时指向 cacert.pem，不要关 ssl_verify
]);
```

token 自动获取、缓存、过期前刷新。所有 API 方法成功返回数组，失败抛异常（见文末）。

## 消息

### 构造消息体

用 `MessageBuilder` 构造，传给 `sendC2C()` / `sendGroup()` / `sendStream()`。被动回复时把事件的 `$d['id']` 传进 `msgId` 参数。

```php
use QQBot\Message\MessageBuilder;

MessageBuilder::text('你好');                       // 文本 msg_type=0
MessageBuilder::markdown("## 标题\n正文");          // Markdown msg_type=2
MessageBuilder::media($fileInfo);                   // 富媒体 msg_type=7，file_info 来自上传接口
MessageBuilder::card($content);                     // 图文卡片 msg_type=8
MessageBuilder::inputNotify(10);                    // 输入中状态，仅单聊
MessageBuilder::withReference($body, $messageId);   // 引用回复
MessageBuilder::wakeup($body);                      // 互动召回，与 msg_id 互斥

// Markdown 里引用已上传的素材图片
MessageBuilder::markdown('![图](qqbot-media://image/v1/xxx)');

// 内嵌键盘
$keyboard = MessageBuilder::keyboard([
    [['id' => '1', 'label' => '按钮一', 'action_type' => 1, 'data' => 'callback-data']],
]);
MessageBuilder::text('点一下', keyboard: $keyboard);
```

### 收发与撤回

```php
// 单聊
$client->message->sendC2C($userOpenid, MessageBuilder::text('你好')); // 完整消息体
$client->message->sendC2CText($userOpenid, '你好');                    // 文本快捷方法
$client->message->sendC2CText($userOpenid, '收到', $d['id'], 1);       // 被动回复：msg_id + msg_seq
$client->message->sendStream($userOpenid, MessageBuilder::text('流式'));
$client->message->recallC2C($userOpenid, $messageId);

// 群聊：$groupOpenid 来自群事件的 d.group_openid，不是 QQ 群号
$client->message->sendGroup($groupOpenid, MessageBuilder::markdown('**群消息**'));
$client->message->sendGroupText($groupOpenid, '大家好', $d['id'], 1);
$client->message->recallGroup($groupOpenid, $messageId);

// 频道 / 私信（第三参可传 msg_id 做被动回复）
$client->message->sendChannel($channelId, '内容');
$client->message->sendDms($guildId, '私信内容');
$client->message->recallChannel($channelId, $messageId);
$client->message->recallDms($guildId, $messageId);
```

## API 模块

统一通过 `$client->模块名->方法()` 调用。带 `$body` 的方法按官方接口文档填字段，下面给的是常见写法。

### user — 机器人与用户

```php
$client->user->getMe();                               // 机器人详情
$client->user->getMyGuilds();                         // 已加入的频道
$client->user->getUserInfo($userOpenid);              // 用户资料
$client->user->generateUrlLink(['guild_id' => '...']); // 分享链接
$client->user->createDms($recipientId);               // 创建私信会话（需有共同频道）
```

### group — QQ 群管理

```php
$client->group->getInfo($groupOpenid);                       // 群信息
$client->group->getBotState($groupOpenid);                   // 机器人在群内状态
$client->group->getAnnounces($groupOpenid, ['limit' => 20]); // 群公告，支持 cursor/limit
$client->group->getMembers($groupOpenid, ['limit' => 100]);  // 群成员
$client->group->getMember($groupOpenid, $memberOpenid);      // 单个成员
$client->group->batchRemoveMembers($groupOpenid, [$openid1, $openid2]);

$client->group->getBlacklist($groupOpenid);                  // 黑名单
$client->group->setBlacklist($groupOpenid, $body);
$client->group->getRestrictChatSetting($groupOpenid);        // 禁言状态
$client->group->setRestrictChatSetting($groupOpenid, $body);
$client->group->getJoinRequestList($groupOpenid, ['limit' => 20]);
$client->group->approvalJoinRequest($groupOpenid, $memberOpenid, $body);

// 入群自动审批策略
$client->group->getJoinApprovalStrategies();
$client->group->createJoinApprovalStrategy($body);
$client->group->updateJoinApprovalStrategy($strategyId, $body);
$client->group->deleteJoinApprovalStrategy($strategyId);
$client->group->executeJoinApprovalStrategy($strategyId);
$client->group->setJoinApprovalWhitelist($strategyId, $body);
```

### guild — 频道管理

```php
$client->guild->getGuild($guildId);                     // 频道详情
$client->guild->getChannels($guildId);                  // 子频道列表
$client->guild->createChannel($guildId, $body);
$client->guild->getMembers($guildId, ['limit' => 100]);
$client->guild->getMember($guildId, $userId);
$client->guild->deleteMember($guildId, $userId);

$client->guild->getRoles($guildId);                     // 身份组
$client->guild->createRole($guildId, $body);
$client->guild->updateRole($guildId, $roleId, $body);
$client->guild->deleteRole($guildId, $roleId);
$client->guild->addMemberRole($guildId, $userId, $roleId);
$client->guild->removeMemberRole($guildId, $userId, $roleId);
$client->guild->getRoleMembers($guildId, $roleId, ['limit' => 100]);

$client->guild->createAnnounce($guildId, $body);        // 公告
$client->guild->deleteAnnounce($guildId, $messageId);
$client->guild->muteGuild($guildId, $body);             // 频道禁言
$client->guild->muteMember($guildId, $userId, $body);   // 成员禁言
$client->guild->getApiPermissions($guildId);            // API 权限
$client->guild->demandApiPermissions($guildId, $body);
$client->guild->getMessageSetting($guildId);            // 消息频率设置
```

### channel — 子频道

```php
$client->channel->get($channelId);                      // 详情
$client->channel->update($channelId, $body);
$client->channel->delete($channelId);

// 权限，需机器人为管理员
$client->channel->getPermissions($channelId, $userId);
$client->channel->updatePermissions($channelId, $userId, ['add' => '权限位', 'remove' => '0']);
$client->channel->getRolePermissions($channelId, $roleId);
$client->channel->updateRolePermissions($channelId, $roleId, $body);

// 精华消息
$client->channel->addPins($channelId, $messageId);
$client->channel->deletePins($channelId, $messageId);
$client->channel->getPins($channelId);

// 日程
$client->channel->createSchedule($channelId, $body);
$client->channel->getSchedules($channelId);
$client->channel->getSchedule($channelId, $scheduleId);
$client->channel->updateSchedule($channelId, $scheduleId, $body);
$client->channel->deleteSchedule($channelId, $scheduleId);

// 音频，需音频机器人权限
$client->channel->controlMic($channelId, $body);        // 上麦/下麦
$client->channel->leaveMic($channelId);                 // 机器人下麦
$client->channel->getOnlineNums($channelId);            // 在线人数
$client->channel->controlAudio($channelId, $body);

// 表情回应：$type 1=系统 2=自定义
$client->channel->addReaction($channelId, $messageId, 1, $emojiId);
$client->channel->deleteReaction($channelId, $messageId, 1, $emojiId);
$client->channel->getReactionUsers($channelId, $messageId, 1, $emojiId);

// 论坛帖子
$client->channel->getThreads($channelId);
$client->channel->createThread($channelId, ['title' => '标题', 'content' => '正文', 'format' => 1]);
$client->channel->getThread($channelId, $threadId);
$client->channel->deleteThread($channelId, $threadId);

// 子频道公告，官方已废弃，建议改用精华消息
$client->channel->createAnnounce($channelId, $body);
$client->channel->deleteAnnounce($channelId, $messageId);
```

### file — 单聊/群聊文件上传

```php
use QQBot\Api\FileApi;

// URL 上传，返回 file_info
$client->file->uploadC2CByUrl($userOpenid, 'https://.../a.png');
$client->file->uploadGroupByUrl($groupOpenid, 'https://.../a.png', FileApi::TYPE_IMAGE, 'a.png');

// 完整 body 上传 / 分片接口
$client->file->uploadC2C($userOpenid, $body);
$client->file->prepareC2C($userOpenid, $body);
$client->file->finishPartC2C($userOpenid, $body);
$client->file->uploadGroup($groupOpenid, $body);
$client->file->prepareGroup($groupOpenid, $body);
$client->file->finishPartGroup($groupOpenid, $body);

// 本地文件一步上传：prepare → PUT → finish → 合并
$client->file->uploadFile('c2c', $userOpenid, '/path/a.png');
$client->file->uploadFile('group', $groupOpenid, '/path/a.png', FileApi::TYPE_VIDEO);
```

`file_type` 常量：`TYPE_IMAGE` / `TYPE_VIDEO` / `TYPE_VOICE` / `TYPE_FILE`。单聊和群聊的 `file_info` 不互通。

### media — Markdown 图片素材

先把图片传成 `qqbot-media://` 引用，再写进 Markdown 消息；有效期内可反复引用。单张不超过 10MB，支持 png/jpeg/gif/webp。

```php
// 一步上传
$r = $client->media->uploadFile('/path/a.png'); // 结果里的 url 即 qqbot-media:// 引用

// 分步：申请 → PUT → 完成
$prepared = $client->media->prepareFile('/path/a.png'); // 或 prepare($body)
$etag     = $client->media->uploadToCos($prepared);     // ETag，即 md5
$r        = $client->media->complete($prepared['upload_id'], $etag);

$client->media->list(['limit' => 20]);   // 有效图片列表
$client->media->delete($imageId);        // 删除，释放配额
```

### interaction — 互动回调

```php
$client->interaction->respond($interactionId, $body);
```

### gateway — WebSocket 接入点

```php
$client->gateway->getUrl();    // 通用 WSS 地址
$client->gateway->getBotUrl(); // 带分片建议
```

### menu — 全局自定义菜单

```php
$client->menu->get();          // 查询
$client->menu->update($body);  // 修改，PUT 全量覆盖
```

### panel — 指令面板

```php
$client->panel->list(['limit' => 20]);
$client->panel->create($body);
$client->panel->get($panelId);
$client->panel->update($panelId, $body);
$client->panel->delete($panelId);
$client->panel->updateTarget($panelId, $body);
```

## Webhook

在开放平台配置回调地址。`$botSecret` 是管理端的 Bot Secret，不是 appSecret。验签失败抛 `SignatureException`。

```php
use QQBot\Webhook\WebhookHandler;
use QQBot\Constant\Event;

$handler = new WebhookHandler($botSecret);
$handler->on(Event::C2C_MESSAGE_CREATE, function ($d) use ($client) {
    $client->message->sendC2CText($d['author']['id'], '收到', $d['id'], 1);
});
$handler->onAny(function ($event, $payload) { /* 任意事件 */ });

// 把返回值原样回给平台；回调验证(op=13)与事件 ACK(op=12)内部已处理
echo $handler->handle(file_get_contents('php://input'), getallheaders());
```

事件名见 `src/Constant/Event.php`，也可直接传字符串。若框架已自行验签，构造时传第二个参数 `false` 关掉内置验签；单独验签用 `$handler->verify($rawBody, $headers)`。

## WebSocket

```php
use QQBot\WebSocket\WebSocketClient;
use QQBot\Constant\Intent;
use QQBot\Constant\Event;

$ws = new WebSocketClient($client, Intent::C2C_GROUP, [0, 1], [
    'max_reconnects' => 10,
    'logger' => function ($level, $msg) { error_log("[$level] $msg"); },
]);
$ws->on(Event::GROUP_AT_MESSAGE_CREATE, function ($d) use ($client) {
    $client->message->sendGroupText($d['group_openid'], '收到', $d['id'], 1);
});
$ws->run(); // 阻塞运行，内置心跳、Resume、断线重连；$ws->stop() 主动停止
```

intents 用 `Intent::combine(Intent::GUILDS, Intent::INTERACTION)` 组合。除 GUILDS / PUBLIC_GUILD_MESSAGES / GUILD_MEMBERS 外都需在开放平台申请权限，否则连接会被拒。

## 异常处理

```php
use QQBot\Exception\ApiException;
use QQBot\Exception\HttpException;
use QQBot\Exception\SignatureException;

try {
    $client->message->sendC2CText($openid, '你好');
} catch (ApiException $e) {
    $e->getCode();    // 平台 err_code
    $e->getMessage(); // 错误说明
    $e->getTraceId(); // 排查用的 trace_id
} catch (HttpException $e) {
    // HTTP 层错误：网络、状态码
} catch (SignatureException $e) {
    // Webhook 验签失败
}
```

## License

MIT
