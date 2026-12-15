<?php
declare(strict_types=1);

namespace QQBot\Exception;

use Throwable;

class HttpException extends QQBotException
{
    /** @var int HTTP 状态码 */
    private $statusCode;

    /** @var string 原始响应体 */
    private $body;

    public function __construct(
        $message = '',
        $statusCode = 0,
        $body = '',
        Throwable $previous = null,
        array $context = []
    ) {
        $this->statusCode = (int) $statusCode;
        $this->body = (string) $body;
        parent::__construct($message, $statusCode, $previous, $context);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getBody(): string
    {
        return $this->body;
    }
}
