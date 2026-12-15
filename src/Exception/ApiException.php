<?php
declare(strict_types=1);

namespace QQBot\Exception;

use Throwable;

/**
 * OpenAPI 业务错误。QQ 平台即使业务失败也可能返回 HTTP 200，
 * 因此以响应体中的 err_code / code 为准。
 */
class ApiException extends QQBotException
{
    /** @var int 平台业务错误码 */
    private $errCode;

    /** @var string 链路追踪 ID */
    private $traceId;

    public function __construct(
        $message = '',
        $errCode = 0,
        $traceId = '',
        Throwable $previous = null,
        array $context = []
    ) {
        $this->errCode = (int) $errCode;
        $this->traceId = (string) $traceId;
        parent::__construct($message, $errCode, $previous, $context);
    }

    public function getErrCode(): int
    {
        return $this->errCode;
    }

    public function getTraceId(): string
    {
        return $this->traceId;
    }
}
