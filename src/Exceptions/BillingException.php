<?php

namespace Axcore\CoreSaas\Exceptions;

use RuntimeException;

/** A billing-hub call failed. The message is safe to show to the customer (already localized or supplied by the hub). */
class BillingException extends RuntimeException
{
}
