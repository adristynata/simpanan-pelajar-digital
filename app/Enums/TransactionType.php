<?php

namespace App\Enums;

enum TransactionType: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Setoran',
            self::Withdrawal => 'Penarikan',
        };
    }

    public function opposite(): self
    {
        return $this === self::Deposit ? self::Withdrawal : self::Deposit;
    }
}
