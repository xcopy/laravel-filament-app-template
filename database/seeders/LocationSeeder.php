<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (
            [
                ['id' => 1, 'code' => 'KG', 'name' => 'Кыргызстан'],
                // ...
            ] as $item
        ) {
            Country::firstOrCreate(
                ['id' => $item['id']],
                ['code' => $item['code'], 'name' => $item['name']]
            );
        }

        foreach (
            [
                ['country_id' => 1, 'name' => 'Бишкек'],
                // ...
            ] as $item
        ) {
            Location::firstOrCreate([
                'country_id' => $item['country_id'],
                'name' => $item['name'],
            ]);
        }
    }
}
