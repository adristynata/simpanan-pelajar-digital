<?php

namespace App\Enums;

enum SchoolLevel: string
{
    case SD = 'SD';
    case SMP = 'SMP';
    case SMA = 'SMA';
    case SMK = 'SMK';
    case Universitas = 'Universitas';

    public function label(): string
    {
        return match ($this) {
            self::SD => 'Sekolah Dasar (SD)',
            self::SMP => 'Sekolah Menengah Pertama (SMP)',
            self::SMA => 'Sekolah Menengah Atas (SMA)',
            self::SMK => 'Sekolah Menengah Kejuruan (SMK)',
            self::Universitas => 'Universitas',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
