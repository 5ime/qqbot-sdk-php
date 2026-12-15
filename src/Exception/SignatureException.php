<?php
declare(strict_types=1);

namespace QQBot\Exception;

use Throwable;

class SignatureException extends QQBotException
{
    public function __construct($message = '', $code = 0, Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous, $context);
    }
}
