<?php
declare(strict_types=1);

namespace QQBot\Webhook;

use QQBot\Constant\Opcode;
use QQBot\Crypto\Ed25519;
use QQBot\Exception\SignatureException;

/**
 * Webhook 回调处理器。
 *
 * 负责两件事：
 *  1. 回调地址验证（op=13）：返回 {plain_token, signature}
 *  2. 事件推送（op=0）：校验 Ed25519 签名，分发事件，返回 op=12 ACK
 */
class WebhookHandler
{
    /** @var string Bot Secret */
    private $secret;

    /** @var callable[] 事件监听器：eventName => [callback, ...] */
    private $listeners = [];

    /** @var callable|null 通配符监听器 */
    private $anyListener;

    /** @var bool 是否强制校验签名 */
    private $verifySignature;

    public function __construct(string $secret, bool $verifySignature = true)
    {
        if ($secret === '') {
            throw new SignatureException('Webhook 需要 Bot Secret 用于签名校验');
        }
        $this->secret = $secret;
        $this->verifySignature = $verifySignature;
    }

    /** 注册事件监听器 */
    public function on(string $event, callable $callback): void
    {
        $this->listeners[$event][] = $callback;
    }

    /** 注册通配符监听器（收到任意事件都调用） */
    public function onAny(callable $callback): void
    {
        $this->anyListener = $callback;
    }

    /**
     * 处理一次 HTTP 回调。
     *
     * @param string $rawBody   原始请求体（不要改造）
     * @param array  $headers   请求头（键名不区分大小写）
     * @return string 应返回给平台的响应体
     * @throws SignatureException
     */
    public function handle(string $rawBody, array $headers): string
    {
        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            throw new SignatureException('回调体不是合法 JSON');
        }

        $op = (int) ($payload['op'] ?? -1);
        $d = $payload['d'] ?? [];

        // 回调地址验证
        if ($op === Opcode::CALLBACK_VALIDATION) {
            return $this->handleValidation($d);
        }

        // 事件推送：先验签
        if ($this->verifySignature) {
            $this->verify($rawBody, $headers);
        }

        if ($op === Opcode::DISPATCH) {
            $event = (string) ($payload['t'] ?? '');
            $this->dispatch($event, $payload);
        }

        // HTTP Callback ACK
        return json_encode(['op' => Opcode::HTTP_CALLBACK_ACK], JSON_UNESCAPED_UNICODE);
    }

    /** 独立验签方法，便于框架中间件调用 */
    public function verify(string $rawBody, array $headers): void
    {
        $signature = $this->findHeader($headers, 'X-Signature-Ed25519');
        $timestamp = $this->findHeader($headers, 'X-Signature-Timestamp');

        if ($signature === null || $timestamp === null) {
            throw new SignatureException('缺少签名请求头 X-Signature-Ed25519 / X-Signature-Timestamp');
        }

        if (!Ed25519::verifyCallback($timestamp, $rawBody, $signature, $this->secret)) {
            throw new SignatureException('回调签名校验失败');
        }
    }

    /** 回调地址验证响应 */
    private function handleValidation($d): string
    {
        $plainToken = is_array($d) ? (string) ($d['plain_token'] ?? '') : '';
        $eventTs = is_array($d) ? (string) ($d['event_ts'] ?? '') : '';
        if ($plainToken === '' || $eventTs === '') {
            throw new SignatureException('回调验证缺少 plain_token / event_ts');
        }
        return json_encode([
            'plain_token' => $plainToken,
            'signature' => Ed25519::signValidation($eventTs, $plainToken, $this->secret),
        ], JSON_UNESCAPED_UNICODE);
    }

    private function dispatch(string $event, array $payload): void
    {
        if ($this->anyListener !== null) {
            call_user_func($this->anyListener, $event, $payload);
        }
        if (isset($this->listeners[$event])) {
            foreach ($this->listeners[$event] as $callback) {
                call_user_func($callback, $payload['d'] ?? [], $payload);
            }
        }
    }

    private function findHeader(array $headers, string $name): ?string
    {
        $target = strtolower($name);
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === $target || strtolower(str_replace('-', '_', (string) $key)) === strtolower(str_replace('-', '_', $name))) {
                return is_array($value) ? ($value[0] ?? null) : $value;
            }
        }
        return null;
    }
}
