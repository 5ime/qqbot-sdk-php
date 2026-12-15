<?php
declare(strict_types=1);

namespace QQBot\Api;

use QQBot\Exception\QQBotException;

/**
 * 富媒体上传：整文件 URL 上传 + 分片上传流程。
 *
 * 单聊与群聊上传接口不互通，file_info 不能跨场景使用。
 */
class FileApi extends AbstractApi
{
    /** file_type：1=图片 2=视频 3=语音 4=文件 */
    const TYPE_IMAGE = 1;
    const TYPE_VIDEO = 2;
    const TYPE_VOICE = 3;
    const TYPE_FILE = 4;

    // ---------- 单聊 ----------

    /** 单聊富媒体上传（URL 上传或携带 upload_id 合并） */
    public function uploadC2C(string $userOpenid, array $body): array
    {
        return $this->request('POST', "/v2/users/{$this->encode($userOpenid)}/files", [], $body) ?? [];
    }

    /** 单聊 URL 上传便捷方法，返回 file_info */
    public function uploadC2CByUrl(string $userOpenid, string $url, int $fileType = self::TYPE_IMAGE, string $fileName = ''): array
    {
        $body = ['file_type' => $fileType, 'url' => $url];
        if ($fileName !== '') {
            $body['file_name'] = $fileName;
        }
        return $this->uploadC2C($userOpenid, $body);
    }

    /** 单聊富媒体预上传（分片） */
    public function prepareC2C(string $userId, array $body): array
    {
        return $this->request('POST', "/v2/users/{$this->encode($userId)}/upload_prepare", [], $body) ?? [];
    }

    /** 单聊分片上传完成 */
    public function finishPartC2C(string $userId, array $body): array
    {
        return $this->request('POST', "/v2/users/{$this->encode($userId)}/upload_part_finish", [], $body) ?? [];
    }

    // ---------- 群聊 ----------

    /** 群聊富媒体上传 */
    public function uploadGroup(string $groupOpenid, array $body): array
    {
        return $this->request('POST', "/v2/groups/{$this->encode($groupOpenid)}/files", [], $body) ?? [];
    }

    /** 群聊 URL 上传便捷方法，返回 file_info */
    public function uploadGroupByUrl(string $groupOpenid, string $url, int $fileType = self::TYPE_IMAGE, string $fileName = ''): array
    {
        $body = ['file_type' => $fileType, 'url' => $url];
        if ($fileName !== '') {
            $body['file_name'] = $fileName;
        }
        return $this->uploadGroup($groupOpenid, $body);
    }

    /** 群聊富媒体预上传（分片） */
    public function prepareGroup(string $groupId, array $body): array
    {
        return $this->request('POST', "/v2/groups/{$this->encode($groupId)}/upload_prepare", [], $body) ?? [];
    }

    /** 群聊分片上传完成 */
    public function finishPartGroup(string $groupId, array $body): array
    {
        return $this->request('POST', "/v2/groups/{$this->encode($groupId)}/upload_part_finish", [], $body) ?? [];
    }

    /**
     * 分片上传本地文件（便捷方法，自动 prepare → PUT → finish → 合并）。
     *
     * @param string $scene 'c2c' 或 'group'
     * @param string $targetId 用户/群 openid
     * @param string $filePath 本地文件路径
     * @param int $fileType
     * @return array 上传接口返回值（含 file_info）
     */
    public function uploadFile(string $scene, string $targetId, string $filePath, int $fileType = self::TYPE_IMAGE): array
    {
        if ($scene !== 'c2c' && $scene !== 'group') {
            throw new QQBotException('scene 只支持 c2c 或 group: ' . $scene);
        }
        if (!is_file($filePath)) {
            throw new QQBotException('文件不存在: ' . $filePath);
        }

        $data = file_get_contents($filePath);
        $size = strlen($data);
        $sha1 = sha1($data);
        $md5 = md5($data);

        $prepareBody = [
            'file_type' => $fileType,
            'file_size' => $size,
            'file_name' => basename($filePath),
            'sha1' => $sha1,
            'md5' => $md5,
        ];

        $prepare = $scene === 'c2c'
            ? $this->prepareC2C($targetId, $prepareBody)
            : $this->prepareGroup($targetId, $prepareBody);

        $uploadId = $prepare['upload_id'] ?? '';
        $blockSize = (int) ($prepare['block_size'] ?? 5242880);
        if ($uploadId === '' || $blockSize <= 0) {
            throw new QQBotException('预上传响应缺少 upload_id 或 block_size', 0, null, $prepare);
        }

        $parts = str_split($data, $blockSize);
        $presignedUrls = $prepare['presigned_urls'] ?? null;
        if (!is_array($presignedUrls) || count($presignedUrls) !== count($parts)) {
            throw new QQBotException('预上传响应缺少与分片数量匹配的 presigned_urls', 0, null, $prepare);
        }

        foreach ($parts as $index => $part) {
            $this->putToUrl($presignedUrls[$index], $part);
            $partBody = [
                'upload_id' => $uploadId,
                'part_number' => $index + 1,
            ];
            if ($scene === 'c2c') {
                $this->finishPartC2C($targetId, $partBody);
            } else {
                $this->finishPartGroup($targetId, $partBody);
            }
        }

        // 所有分片完成后，携带 upload_id 调用上传接口合并
        $finalBody = ['upload_id' => $uploadId];
        return $scene === 'c2c'
            ? $this->uploadC2C($targetId, $finalBody)
            : $this->uploadGroup($targetId, $finalBody);
    }

    private function putToUrl(string $url, string $data): void
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $data,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream'],
        ]);
        $result = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($result === false || $status < 200 || $status >= 300) {
            throw new QQBotException('分片 PUT 失败: ' . ($error ?: "HTTP {$status}"));
        }
    }
}
