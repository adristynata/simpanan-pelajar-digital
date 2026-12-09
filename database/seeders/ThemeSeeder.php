<?php

namespace Database\Seeders;

use App\Models\Theme;
use Illuminate\Database\Seeder;

class ThemeSeeder extends Seeder
{
    public function run(): void
    {
        $themes = [
            [
                'slug' => 'natal',
                'name' => 'Natal',
                'description' => 'Nuansa pohon natal dan salju untuk perayaan Natal.',
            ],
            [
                'slug' => 'idul-fitri',
                'name' => 'Idul Fitri',
                'description' => 'Nuansa ketupat dan lampion untuk perayaan Idul Fitri.',
            ],
            [
                'slug' => 'tahun-baru',
                'name' => 'Tahun Baru',
                'description' => 'Nuansa kembang api untuk pergantian tahun.',
            ],
        ];

        foreach ($themes as $theme) {
            Theme::query()->updateOrCreate(
                ['slug' => $theme['slug']],
                [
                    'name' => $theme['name'],
                    'description' => $theme['description'],
                    'is_active' => true,
                    'is_default' => false,
                ]
            );
        }
    }
}