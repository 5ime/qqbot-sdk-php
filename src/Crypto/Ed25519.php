<?php

declare(strict_types=1);

namespace QQBot\Crypto;

use QQBot\Exception\SignatureException;

/**
 * Ed25519 签名验签，直接走 ext-sodium（PHP 7.2+ 内置扩展）。
 *
 * 只有这一条路径，没有 gmp / bcmath 回退，也没有多后端选择；
 * ext-sodium 缺失时 autoload.php 会直接报错。
 *
 * QQ 机器人开放平台约定：
 *   seed = botSecret 反复拼接至 >= 32 字节，取前 32 字节
 *   publicKey / privateKey = ed25519.GenerateKey(seed)
 *   验签消息 = timestamp + rawBody
 */
final class Ed25519
{
    /**
     * 由 botSecret 生成 32 字节 seed（官方 repeat 规则）。
     */
    public static function seedFromSecret(string $secret): string
    {
        if ($secret === '') {
            throw new SignatureException('Bot Secret 不能为空');
        }
        $seed = $secret;
        while (strlen($seed) < 32) {
            $seed .= $seed;
        }
        return substr($seed, 0, 32);
    }

    /**
     * 由 seed 生成密钥对，返回 ['public_key' => 32字节, 'private_key' => 64字节]。
     * private_key 为 seed(32) || public_key(32)，与 Go ed25519 一致。
     */
    public static function keyPairFromSeed(string $seed): array
    {
        if (strlen($seed) !== 32) {
            throw new SignatureException('seed 必须为 32 字节');
        }

        $keypair = sodium_crypto_sign_seed_keypair($seed);
        return [
            'public_key' => sodium_crypto_sign_publickey($keypair),
            'private_key' => sodium_crypto_sign_secretkey($keypair),
        ];
    }

    /**
     * 签名，返回 64 字节原始签名。
     */
    public static function sign(string $message, string $privateKey): string
    {
        if (strlen($privateKey) !== 64) {
            throw new SignatureException('private_key 必须为 64 字节');
        }
        return sodium_crypto_sign_detached($message, $privateKey);
    }

    /**
     * 验签。$signature 为 64 字节原始签名（非 hex）。
     */
    public static function verify(string $message, string $signature, string $publicKey): bool
    {
        if (strlen($signature) !== 64 || strlen($publicKey) !== 32) {
            return false;
        }
        try {
            return sodium_crypto_sign_verify_detached($signature, $message, $publicKey);
        } catch (\Throwable $e) {
            // 纯 PHP 实现遇到非法点会抛 SodiumException，原生实现返回 false；这里统一为 false
            return false;
        }
    }

    /**
     * 校验 QQ 回调签名。
     * @param string $timestamp X-Signature-Timestamp
     * @param string $body      HTTP 原始 body
     * @param string $sigHex    X-Signature-Ed25519（hex 编码）
     * @param string $secret    Bot Secret
     * @throws SignatureException
     */
    public static function verifyCallback(string $timestamp, string $body, string $sigHex, string $secret): bool
    {
        $sig = @hex2bin($sigHex);
        if ($sig === false || strlen($sig) !== 64) {
            throw new SignatureException('签名格式非法：X-Signature-Ed25519 应为 128 位 hex');
        }
        $seed = self::seedFromSecret($secret);
        $keys = self::keyPairFromSeed($seed);
        return self::verify($timestamp . $body, $sig, $keys['public_key']);
    }

    /**
     * 计算回调地址验证签名（op=13），返回 hex 字符串。
     */
    public static function signValidation(string $eventTs, string $plainToken, string $secret): string
    {
        $seed = self::seedFromSecret($secret);
        $keys = self::keyPairFromSeed($seed);
        return bin2hex(self::sign($eventTs . $plainToken, $keys['private_key']));
    }
}
