<?php

namespace Database\Seeders;

use App\Models\Route;
use Illuminate\Database\Seeder;

class RouteSeeder extends Seeder
{
    public function run(): void
    {
        $routes = [
            ['origin' => 'IST', 'destination' => 'MOW', 'name' => 'Стамбул ↔ Москва'],
            ['origin' => 'AYT', 'destination' => 'LED', 'name' => 'Анталья ↔ Питер'],
            ['origin' => 'IST', 'destination' => 'LED', 'name' => 'Стамбул ↔ Питер'],
            ['origin' => 'AYT', 'destination' => 'MOW', 'name' => 'Анталья ↔ Москва'],
            ['origin' => 'AYT', 'destination' => 'AER', 'name' => 'Анталья ↔ Сочи'],
            ['origin' => 'IST', 'destination' => 'AER', 'name' => 'Стамбул ↔ Сочи'],
        ];

        foreach ($routes as $route) {
            Route::firstOrCreate(
                [
                    'origin' => $route['origin'],
                    'destination' => $route['destination']
                ],
                $route
            );
        }
    }
}
