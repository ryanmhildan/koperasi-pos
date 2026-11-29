<?php

namespace App\Exceptions;

/**
 * A checkout rule failed (e.g. not enough stock or wallet balance).
 * The message is shown to the cashier as-is.
 */
class PosTransactionException extends \RuntimeException
{
}
