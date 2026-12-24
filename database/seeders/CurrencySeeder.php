<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        collect([
            ['code' => 'KGS', 'name' => 'Сом'],
            ['code' => 'USD', 'name' => 'Доллар'],
            ['code' => 'EUR', 'name' => 'Евро'],
        ])->each(function ($item) {
            Currency::firstOrCreate(
                ['code' => $item['code']],
                ['name' => $item['name']],
            );
        });
    }
}
