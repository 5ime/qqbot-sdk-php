<?php
declare(strict_types=1);

namespace QQBot\Message;

/**
 * 消息请求体构造器。
 *
 * msg_type：0=文本 2=Markdown 6=输入中状态 7=富媒体 8=图文卡片
 */
final class MessageBuilder
{
    /** 文本消息 (msg_type=0) */
    public static function text(
        string $content,
        string $msgId = null,
        int $msgSeq = null,
        array $keyboard = null,
        array $messageReference = null
    ): array {
        $body = ['msg_type' => 0, 'content' => $content];
        self::appendCommon($body, $msgId, $msgSeq, $keyboard, $messageReference);
        return $body;
    }

    /** Markdown 消息 (msg_type=2) */
    public static function markdown(
        string $content,
        string $msgId = null,
        int $msgSeq = null,
        array $keyboard = null,
        bool $forceVerifyImage = false
    ): array {
        $body = [
            'msg_type' => 2,
            'markdown' => [
                'content' => $content,
                'force_verify_image_resource' => $forceVerifyImage,
            ],
        ];
        self::appendCommon($body, $msgId, $msgSeq, $keyboard, null);
        return $body;
    }

    /** 富媒体消息 (msg_type=7)，file_info 来自上传接口 */
    public static function media(
        string $fileInfo,
        string $msgId = null,
        int $msgSeq = null,
        array $keyboard = null
    ): array {
        $body = [
            'msg_type' => 7,
            'media' => ['file_info' => $fileInfo],
        ];
        self::appendCommon($body, $msgId, $msgSeq, $keyboard, null);
        return $body;
    }

    /** 图文卡片消息 (msg_type=8) */
    public static function card(array $content, string $msgId = null, int $msgSeq = null): array
    {
        $body = [
            'msg_type' => 8,
            'card' => ['type' => 'tuwen', 'content' => $content],
        ];
        self::appendCommon($body, $msgId, $msgSeq, null, null);
        return $body;
    }

    /** 输入中状态 (msg_type=6，仅单聊) */
    public static function inputNotify(int $seconds = 10): array
    {
        return [
            'msg_type' => 6,
            'input_notify' => [
                'input_type' => 1,
                'input_second' => max(1, min(60, $seconds)),
            ],
        ];
    }

    /** 互动召回消息（与 msg_id / event_id 互斥） */
    public static function wakeup(array $body): array
    {
        $body['is_wakeup'] = true;
        unset($body['msg_id'], $body['event_id']);
        return $body;
    }

    /** 引用回复 */
    public static function withReference(array $body, string $messageId): array
    {
        $body['message_reference'] = ['message_id' => $messageId];
        return $body;
    }

    /** 构造内嵌键盘（buttons: 每个按钮 ['id','label','action_type','data','style']） */
    public static function keyboard(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $buttons = [];
            foreach ($row as $btn) {
                $item = [
                    'id' => $btn['id'] ?? '',
                    'render_data' => [
                        'label' => $btn['label'] ?? '',
                        'visited_label' => $btn['visited_label'] ?? ($btn['label'] ?? ''),
                        'style' => (int) ($btn['style'] ?? 1),
                    ],
                    'action' => [
                        'type' => (int) ($btn['action_type'] ?? 1),
                        'permission' => [
                            'type' => (int) ($btn['permission_type'] ?? 2),
                        ],
                    ],
                ];
                if (isset($btn['data'])) {
                    $item['action']['data'] = $btn['data'];
                }
                if (isset($btn['enter'])) {
                    $item['action']['enter'] = (bool) $btn['enter'];
                }
                $buttons[] = $item;
            }
            $out[] = ['buttons' => $buttons];
        }
        return ['content' => ['rows' => $out]];
    }

    private static function appendCommon(
        array &$body,
        ?string $msgId,
        ?int $msgSeq,
        ?array $keyboard,
        ?array $reference
    ): void {
        if ($msgId !== null) {
            $body['msg_id'] = $msgId;
        }
        if ($msgSeq !== null) {
            $body['msg_seq'] = $msgSeq;
        }
        if ($keyboard !== null) {
            $body['keyboard'] = $keyboard;
        }
        if ($reference !== null) {
            $body['message_reference'] = $reference;
        }
    }
}
