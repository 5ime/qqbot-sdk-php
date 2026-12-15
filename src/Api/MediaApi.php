<?php
declare(strict_types=1);

namespace QQBot\Api;

use QQBot\Exception\QQBotException;

/**
 * 素材管理（Markdown 图片预上传）。
 *
 * 开发者把 Markdown 消息要用的图片先传到平台，拿到 qqbot-media:// 引用后
 * 写进 Markdown，无需依赖外网资源；有效期内可反复引用，发送时平台自动转存。
 *
 * 完整流程：
 *   1. prepare()        申请上传，拿 upload_id + presigned_url
 *   2. uploadToCos()    用 presigned_url 以 PUT 直传图片二进制，取回 ETag
 *   3. complete()       用 upload_id + ETag(即 md5) 完成，拿 qqbot-media:// 引用
 *
 * 限制：单张 <= 10MB，支持 png/jpeg/gif/webp，扩展名需与 Content-Type 一致。
 */
class MediaApi extends AbstractApi
{
    /** 允许的图片 MIME */
    const CONTENT_TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    /** 申请上传，返回 upload_id / presigned_url / expires_in */
    public function prepare(array $body): array
    {
        return $this->request('POST', '/v2/media-images/prepare', [], $body) ?? [];
    }

    /**
     * 一步申请：按本地文件计算 md5/sha1/size 并 prepare。
     * 返回 prepare 结果，另附 _file 便于随后 uploadToCos()。
     */
    public function prepareFile(string $filePath, string $contentType = ''): array
    {
        if (!is_file($filePath)) {
            throw new QQBotException('文件不存在: ' . $filePath);
        }
        $size = filesize($filePath);
        if ($size === false) {
            throw new QQBotException('无法读取文件大小: ' . $filePath);
        }
        if ($size > 10 * 1024 * 1024) {
            throw new QQBotException('图片超过 10MB 限制: ' . $filePath);
        }
        $md5 = md5_file($filePath);
        $sha1 = sha1_file($filePath);
        if ($contentType === '') {
            $contentType = $this->guessContentType($filePath);
        }
        if (!in_array($contentType, self::CONTENT_TYPES, true)) {
            throw new QQBotException('不支持的图片类型: ' . $contentType);
        }

        $result = $this->prepare([
            'file_name' => basename($filePath),
            'file_size' => $size,
            'content_type' => $contentType,
            'md5' => $md5,
            'sha1' => $sha1,
        ]);
        $result['_file'] = ['path' => $filePath, 'content_type' => $contentType];
        return $result;
    }

    /**
     * 把本地图片二进制 PUT 到预签名 URL，返回 COS 的 ETag（已去掉引号）。
     * $prepared 为 prepare()/prepareFile() 的返回。
     */
    public function uploadToCos(array $prepared): string
    {
        $url = $prepared['presigned_url'] ?? '';
        $file = $prepared['_file']['path'] ?? '';
        $contentType = $prepared['_file']['content_type'] ?? 'application/octet-stream';
        if (!$url || !$file || !is_file($file)) {
            throw new QQBotException('uploadToCos 缺少 presigned_url 或本地文件');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => file_get_contents($file),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            // Content-Type 必须与 prepare 时声明完全一致，否则 COS 返回 403
            CURLOPT_HTTPHEADER => ['Content-Type: ' . $contentType],
            CURLOPT_HEADER => true,
        ]);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        if ($response === false) {
            throw new QQBotException('图片 PUT 失败: ' . $error);
        }
        if ($status < 200 || $status >= 300) {
            throw new QQBotException('图片 PUT 失败: HTTP ' . $status);
        }
        $headers = substr($response, 0, $headerSize);
        if (!preg_match('/^ETag:\s*"?([\w]+)"?\s*$/mi', $headers, $m)) {
            throw new QQBotException('COS 响应缺少 ETag，无法完成上传');
        }
        return $m[1];
    }

    /** 完成上传，返回 image_id / url(qqbot-media://) / ttl / preview_url */
    public function complete(string $uploadId, string $md5): array
    {
        return $this->request('POST', '/v2/media-images/complete', [], [
            'upload_id' => $uploadId,
            'md5' => $md5,
        ]) ?? [];
    }

    /**
     * 一步上传本地图片，返回 complete 的结果（含 qqbot-media:// 引用）。
     */
    public function uploadFile(string $filePath, string $contentType = ''): array
    {
        $prepared = $this->prepareFile($filePath, $contentType);
        $etag = $this->uploadToCos($prepared);
        return $this->complete($prepared['upload_id'], $etag);
    }

    /** 查询有效图片列表（游标分页） */
    public function list(array $query = []): array
    {
        return $this->request('GET', '/v2/media-images', $query) ?? [];
    }

    /** 删除图片，释放配额；已发送的消息不受影响 */
    public function delete(string $imageId)
    {
        return $this->request('DELETE', "/v2/media-images/{$this->encode($imageId)}/delete");
    }

    private function guessContentType(string $filePath): string
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $map = [
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];
        return $map[$ext] ?? 'application/octet-stream';
    }
}
