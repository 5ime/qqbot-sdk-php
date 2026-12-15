<?php
declare(strict_types=1);

namespace QQBot\Exception;

use Throwable;

class QQBotException extends \Exception
{
    /** @var array 原始上下文数据 */
    protected $context;

    public function __construct($message = '', $code = 0, Throwable $previous = null, array $context = [])
    {
        $this->context = $context;
        parent::__construct($message, is_numeric($code) ? (int) $code : 0, $previous);
    }

    public function getContext(): array
    {
        return $this->context;
    }
}
