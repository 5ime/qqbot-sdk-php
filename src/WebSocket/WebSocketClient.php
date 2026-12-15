<?php
declare(strict_types=1);

namespace QQBot\WebSocket;

use QQBot\Auth\AccessToken;
use QQBot\Client;
use QQBot\Constant\Intent;
use QQBot\Constant\Opcode;
use QQBot\Exception\QQBotException;

/**
 * QQ 机器人 WebSocket 客户端（基于 stream_socket，无扩展依赖）。
 *
 * 特性：Hello → Identify → 心跳 → 事件分发 → Resume 恢复 → 断线自动重连。
 */
class WebSocketClient
{
    /** @var Client */
    private $client;

    /** @var AccessToken */
    private $accessToken;

    /** @var int 订阅的事件 intents */
    private $intents;

    /** @var array [shardId, shardCount] */
    private $shard;

    /** @var callable[] event => callback[] */
    private $listeners = [];

    /** @var callable|null */
    private $anyListener;

    /** @var resource|null */
    private $socket;

    /** @var string 读缓冲 */
    private $buffer = '';

    /** @var string|null 网关 URL */
    private $gatewayUrl;

    /** @var string|null session id */
    private $sessionId;

    /** @var int 最新序列号 s */
    private $sequence = 0;

    /** @var int 心跳间隔（毫秒） */
    private $heartbeatInterval = 45000;

    /** @var float 上次收到心跳 ACK 的时间 */
    private $lastAckAt = 0.0;

    /** @var bool 是否收到 READY（用于判断是否需要 resume） */
    private $identified = false;

    /** @var int 最大重连次数 */
    private $maxReconnects;

    /** @var bool 停止标志 */
    private $stopped = false;

    /** @var callable|null 状态日志回调 function(string $level, string $message) */
    private $logger;

    /** @var array */
    private $options;

    public function __construct(Client $client, int $intents = null, array $shard = [0, 1], array $options = [])
    {
        $this->client = $client;
        $this->accessToken = $client->getAccessToken();
        $this->intents = $intents ?? Intent::DEFAULT;
        $this->shard = $shard;
        $this->maxReconnects = (int) ($options['max_reconnects'] ?? 10);
        $this->logger = $options['logger'] ?? null;
        $this->options = $options;
    }

    public function on(string $event, callable $callback): void
    {
        $this->listeners[$event][] = $callback;
    }

    public function onAny(callable $callback): void
    {
        $this->anyListener = $callback;
    }

    /** 获取网关地址（优先沙箱/自定义 base_uri 对应的 /gateway） */
    private function resolveGateway(): string
    {
        if ($this->gatewayUrl !== null) {
            return $this->gatewayUrl;
        }
        $data = $this->client->gateway->getUrl();
        $url = $data['url'] ?? 'wss://api.bot.qq.com/websocket/';
        $this->gatewayUrl = (string) $url;
        return $this->gatewayUrl;
    }

    /** 显式指定网关地址 */
    public function setGatewayUrl(string $url): void
    {
        $this->gatewayUrl = $url;
    }

    /**
     * 建立连接并进入事件循环（阻塞）。
     */
    public function run(): void
    {
        $reconnects = 0;
        $this->stopped = false;

        while (!$this->stopped && $reconnects <= $this->maxReconnects) {
            try {
                $this->connectAndLoop();
                $reconnects = 0; // 正常退出后重置
            } catch (\Throwable $e) {
                $this->log('error', 'WebSocket 异常: ' . $e->getMessage());
                $reconnects++;
            }

            $this->closeSocket();
            if (!$this->stopped && $reconnects <= $this->maxReconnects) {
                $delay = min(30, 1 * $reconnects);
                $this->log('info', "{$delay}s 后重连...");
                sleep($delay);
            }
        }
    }

    /** 单次连接生命周期 */
    private function connectAndLoop(): void
    {
        $url = $this->resolveGateway();
        $this->log('info', '连接网关: ' . $url);
        $this->socket = $this->openSocket($url);
        $this->buffer = '';
        $this->lastAckAt = microtime(true);

        while (!$this->stopped && $this->socket) {
            $read = [$this->socket];
            $write = null;
            $except = null;
            $timeout = max(1, (int) ($this->heartbeatInterval / 1000));

            $n = @stream_select($read, $write, $except, $timeout, 0);
            if ($n === false) {
                throw new QQBotException('stream_select 失败');
            }

            if ($n > 0) {
                $chunk = fread($this->socket, 65536);
                if ($chunk === false || $chunk === '') {
                    if (feof($this->socket)) {
                        throw new QQBotException('连接已被服务端关闭');
                    }
                    continue;
                }
                $this->buffer .= $chunk;
                $this->processBuffer();
            } else {
                // select 超时：发送心跳
                $this->sendHeartbeat();
            }

            $this->checkHeartbeatTimeout();
        }
    }

    private function processBuffer(): void
    {
        while (($decoded = Frame::decode($this->buffer)) !== null) {
            $this->buffer = substr($this->buffer, $decoded['consumed']);
            $frame = $decoded['frame'];
            $this->handleFrame($frame);
        }
    }

    private function handleFrame(array $frame): void
    {
        switch ($frame['opcode']) {
            case Frame::OP_PING:
                $this->sendFrame(Frame::encode('', Frame::OP_PONG));
                break;
            case Frame::OP_PONG:
                break;
            case Frame::OP_CLOSE:
                throw new QQBotException('收到关闭帧');
            case Frame::OP_TEXT:
            case Frame::OP_BINARY:
                $payload = json_decode($frame['payload'], true);
                if (is_array($payload)) {
                    $this->handlePayload($payload);
                }
                break;
        }
    }

    private function handlePayload(array $payload): void
    {
        $op = (int) ($payload['op'] ?? -1);
        $d = $payload['d'] ?? null;

        switch ($op) {
            case Opcode::HELLO:
                $this->heartbeatInterval = (int) ($d['heartbeat_interval'] ?? 45000);
                // 收到 Hello 后发送 Identify 或 Resume
                if ($this->identified && $this->sessionId !== null) {
                    $this->sendResume();
                } else {
                    $this->sendIdentify();
                }
                // 立即发一次心跳
                $this->sendHeartbeat();
                break;

            case Opcode::DISPATCH:
                $s = (int) ($payload['s'] ?? 0);
                if ($s > 0) {
                    $this->sequence = $s;
                }
                $event = (string) ($payload['t'] ?? '');
                $this->dispatchEvent($event, $payload);
                break;

            case Opcode::HEARTBEAT_ACK:
                $this->lastAckAt = microtime(true);
                break;

            case Opcode::HEARTBEAT:
                $this->sendHeartbeat();
                break;

            case Opcode::RECONNECT:
                $this->log('info', '服务端要求重连');
                $this->closeSocket();
                break;

            case Opcode::INVALID_SESSION:
                // session 失效，清除状态，下次走 Identify
                $this->sessionId = null;
                $this->identified = false;
                $this->sequence = 0;
                $this->log('info', 'session 失效，将重新鉴权');
                $this->closeSocket();
                break;
        }
    }

    private function dispatchEvent(string $event, array $payload): void
    {
        if ($event === 'READY') {
            $this->sessionId = (string) ($payload['d']['session_id'] ?? '');
            $this->identified = true;
            $this->log('info', 'READY, session=' . $this->sessionId);
        }

        if ($this->anyListener !== null) {
            call_user_func($this->anyListener, $event, $payload);
        }
        if (isset($this->listeners[$event])) {
            foreach ($this->listeners[$event] as $callback) {
                call_user_func($callback, $payload['d'] ?? [], $payload);
            }
        }
    }

    private function sendIdentify(): void
    {
        $payload = [
            'op' => Opcode::IDENTIFY,
            'd' => [
                'token' => $this->accessToken->getAuthorization(),
                'intents' => $this->intents,
                'shard' => $this->shard,
                'properties' => [
                    '$os' => PHP_OS,
                    '$browser' => 'qqbot-php-sdk',
                    '$device' => 'qqbot-php-sdk',
                ],
            ],
        ];
        $this->sendJson($payload);
        $this->log('info', '已发送 Identify, intents=' . $this->intents);
    }

    private function sendResume(): void
    {
        $payload = [
            'op' => Opcode::RESUME,
            'd' => [
                'token' => $this->accessToken->getAuthorization(),
                'session_id' => $this->sessionId,
                'seq' => $this->sequence,
            ],
        ];
        $this->sendJson($payload);
        $this->log('info', '已发送 Resume, seq=' . $this->sequence);
    }

    private function sendHeartbeat(): void
    {
        $this->sendJson([
            'op' => Opcode::HEARTBEAT,
            'd' => $this->sequence > 0 ? $this->sequence : null,
        ]);
    }

    private function checkHeartbeatTimeout(): void
    {
        if ($this->lastAckAt === 0.0) {
            return;
        }
        $timeoutSec = ($this->heartbeatInterval * 2) / 1000;
        if (microtime(true) - $this->lastAckAt > $timeoutSec) {
            throw new QQBotException('心跳超时，未收到 ACK');
        }
    }

    private function sendJson(array $payload): void
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->sendFrame(Frame::encode($json, Frame::OP_TEXT));
    }

    private function sendFrame(string $frame): void
    {
        if (!$this->socket) {
            return;
        }
        $len = strlen($frame);
        $written = 0;
        while ($written < $len) {
            $n = @fwrite($this->socket, substr($frame, $written));
            if ($n === false || $n === 0) {
                throw new QQBotException('写入 WebSocket 失败');
            }
            $written += $n;
        }
    }

    /** WebSocket 握手 */
    private function openSocket(string $url)
    {
        $parts = parse_url($url);
        if (!$parts || !isset($parts['host'])) {
            throw new QQBotException('网关 URL 非法: ' . $url);
        }
        $scheme = strtolower($parts['scheme'] ?? 'wss');
        $host = $parts['host'];
        $port = $parts['port'] ?? ($scheme === 'wss' ? 443 : 80);
        $path = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');

        $target = ($scheme === 'wss' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $sslVerify = (bool) ($this->options['ssl_verify'] ?? true);
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => $sslVerify,
                'verify_peer_name' => $sslVerify,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);

        $socket = @stream_socket_client(
            $target,
            $errno,
            $errstr,
            10,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if ($socket === false) {
            throw new QQBotException("连接网关失败: {$errstr} ({$errno})");
        }
        stream_set_timeout($socket, 30);
        stream_set_blocking($socket, true);

        $key = base64_encode(random_bytes(16));
        $request = "GET {$path} HTTP/1.1\r\n"
            . "Host: {$host}:{$port}\r\n"
            . "Upgrade: websocket\r\n"
            . "Connection: Upgrade\r\n"
            . "Sec-WebSocket-Key: {$key}\r\n"
            . "Sec-WebSocket-Version: 13\r\n"
            . "User-Agent: qqbot-php-sdk/1.0\r\n"
            . "\r\n";
        fwrite($socket, $request);

        $response = '';
        while (($line = fgets($socket)) !== false) {
            $response .= $line;
            if ($line === "\r\n" || $line === "\n") {
                break;
            }
        }
        if (strpos($response, '101 Switching Protocols') === false && strpos($response, '101 WebSocket Protocol Handshake') === false) {
            fclose($socket);
            throw new QQBotException('WebSocket 握手失败: ' . mb_substr($response, 0, 200));
        }
        return $socket;
    }

    private function closeSocket(): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    /** 主动停止事件循环 */
    public function stop(): void
    {
        $this->stopped = true;
        $this->closeSocket();
    }

    private function log(string $level, string $message): void
    {
        if ($this->logger !== null) {
            call_user_func($this->logger, $level, $message);
        }
    }
}
