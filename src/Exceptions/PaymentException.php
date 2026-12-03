<?php

namespace Axcore\CoreSaas\Exceptions;

use RuntimeException;

/** Always carries a translated, user-readable message that is safe to show to the end user. */
class PaymentException extends RuntimeException
{
    public static function t(string $key, array $replace = []): self
    {
        return new self(trans('core-saas::payments.'.$key, $replace));
    }
}
