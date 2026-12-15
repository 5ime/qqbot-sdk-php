<?php
declare(strict_types=1);

namespace QQBot\Http;

class Response
{
    /** @var int */
    private $statusCode;

    /** @var array 小写 header 名 => 值 */
    private $headers;

    /** @var string */
    private $body;

    /** @var array|null 解析后的 JSON */
    private $data;

    public function __construct(int $statusCode, array $headers, string $body)
    {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        $this->body = $body;
        $this->data = json_decode($body, true);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getHeader(string $name): ?string
    {
        $key = strtolower($name);
        return $this->headers[$key] ?? null;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * @return array|null
     */
    public function getData()
    {
        return $this->data;
    }

    public function isJson(): bool
    {
        return $this->data !== null;
    }

    /** 链路追踪 ID */
    public function getTraceId(): ?string
    {
        return $this->getHeader('X-Tps-trace-ID')
            ?? (is_array($this->data) ? ($this->data['trace_id'] ?? null) : null);
    }

    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }
}
