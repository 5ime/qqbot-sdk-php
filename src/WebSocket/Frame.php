<?php
declare(strict_types=1);

namespace QQBot\WebSocket;

use QQBot\Exception\QQBotException;

/**
 * RFC 6455 WebSocket 帧编解码。
 */
final class Frame
{
    const OP_CONT = 0x0;
    const OP_TEXT = 0x1;
    const OP_BINARY = 0x2;
    const OP_CLOSE = 0x8;
    const OP_PING = 0x9;
    const OP_PONG = 0xA;

    /**
     * 编码一帧（客户端发送必须掩码）。
     */
    public static function encode(string $payload, int $opcode = self::OP_TEXT, bool $masked = true): string
    {
        $len = strlen($payload);
        $finOp = 0x80 | ($opcode & 0x0F);
        $header = chr($finOp);

        if ($len < 126) {
            $header .= chr(($masked ? 0x80 : 0) | $len);
        } elseif ($len < 65536) {
            $header .= chr(($masked ? 0x80 : 0) | 126) . pack('n', $len);
        } else {
            $header .= chr(($masked ? 0x80 : 0) | 127) . pack('J', $len);
        }

        if (!$masked) {
            return $header . $payload;
        }

        $mask = random_bytes(4);
        $maskedPayload = self::mask($payload, $mask);
        return $header . $mask . $maskedPayload;
    }

    /**
     * 从字节缓冲解析一帧，返回 ['frame'=>..., 'consumed'=>int] 或 null（数据不完整）。
     *
     * @return array|null
     */
    public static function decode(string $buffer): ?array
    {
        $bufLen = strlen($buffer);
        if ($bufLen < 2) {
            return null;
        }

        $first = ord($buffer[0]);
        $second = ord($buffer[1]);
        $fin = ($first & 0x80) !== 0;
        $rsv = ($first >> 4) & 0x07;
        $opcode = $first & 0x0F;
        $masked = ($second & 0x80) !== 0;
        $len = $second & 0x7F;

        $offset = 2;
        if ($len === 126) {
            if ($bufLen < $offset + 2) {
                return null;
            }
            $len = unpack('n', substr($buffer, $offset, 2))[1];
            $offset += 2;
        } elseif ($len === 127) {
            if ($bufLen < $offset + 8) {
                return null;
            }
            $len = unpack('J', substr($buffer, $offset, 8))[1];
            $offset += 8;
        }

        if ($rsv !== 0) {
            throw new QQBotException('WebSocket 帧 RSV 位非零');
        }
        if ($len > 64 * 1024 * 1024) {
            throw new QQBotException('WebSocket 帧过大: ' . $len);
        }

        $maskKey = '';
        if ($masked) {
            if ($bufLen < $offset + 4) {
                return null;
            }
            $maskKey = substr($buffer, $offset, 4);
            $offset += 4;
        }

        if ($bufLen < $offset + $len) {
            return null;
        }

        $payload = substr($buffer, $offset, $len);
        if ($masked) {
            $payload = self::mask($payload, $maskKey);
        }

        return [
            'frame' => [
                'fin' => $fin,
                'opcode' => $opcode,
                'masked' => $masked,
                'payload' => $payload,
            ],
            'consumed' => $offset + $len,
        ];
    }

    private static function mask(string $data, string $key): string
    {
        $len = strlen($data);
        if ($len === 0) {
            return '';
        }
        $out = $data ^ str_repeat($key, (int) ceil($len / 4));
        return substr($out, 0, $len);
    }
}
