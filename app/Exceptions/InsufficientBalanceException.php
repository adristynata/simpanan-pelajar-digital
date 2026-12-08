<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientBalanceException extends RuntimeException
{
    public function __construct(string $message = 'Saldo tidak mencukupi untuk penarikan ini.')
    {
        parent::__construct($message);
    }
}
