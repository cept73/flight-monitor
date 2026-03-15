<?php

namespace Database\Seeders;

use App\Models\MonitorGroup;
use App\Models\Route;
use Illuminate\Database\Seeder;

class MonitorGroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            // === БЛИЖНЕЕ ЗАРУБЕЖЬЕ ===
            [
                'name' => 'Россия ⇄ Турция',
                'country_from' => 'RU',
                'country_to' => 'TR',
                'telegram_channel_id' => '@russia_turkey_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 25,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'IST', 'name' => 'Москва ↔ Стамбул'],
                    ['origin' => 'MOW', 'destination' => 'AYT', 'name' => 'Москва ↔ Анталья'],
                    ['origin' => 'LED', 'destination' => 'IST', 'name' => 'Питер ↔ Стамбул'],
                    ['origin' => 'LED', 'destination' => 'AYT', 'name' => 'Питер ↔ Анталья'],
                    ['origin' => 'AER', 'destination' => 'IST', 'name' => 'Сочи ↔ Стамбул'],
                    ['origin' => 'KZN', 'destination' => 'IST', 'name' => 'Казань ↔ Стамбул'],
                    ['origin' => 'UFA', 'destination' => 'IST', 'name' => 'Уфа ↔ Стамбул'],
                    ['origin' => 'MOW', 'destination' => 'DLM', 'name' => 'Москва ↔ Даламан'],
                    ['origin' => 'MOW', 'destination' => 'BJV', 'name' => 'Москва ↔ Бодрум'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ ОАЭ',
                'country_from' => 'RU',
                'country_to' => 'AE',
                'telegram_channel_id' => '@russia_uae_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 30,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'DXB', 'name' => 'Москва ↔ Дубай'],
                    ['origin' => 'LED', 'destination' => 'DXB', 'name' => 'Питер ↔ Дубай'],
                    ['origin' => 'AER', 'destination' => 'DXB', 'name' => 'Сочи ↔ Дубай'],
                    ['origin' => 'MOW', 'destination' => 'AUH', 'name' => 'Москва ↔ Абу-Даби'],
                    ['origin' => 'LED', 'destination' => 'AUH', 'name' => 'Питер ↔ Абу-Даби'],
                    ['origin' => 'MOW', 'destination' => 'SHJ', 'name' => 'Москва ↔ Шарджа'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Египет',
                'country_from' => 'RU',
                'country_to' => 'EG',
                'telegram_channel_id' => '@russia_egypt_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 20,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'SSH', 'name' => 'Москва ↔ Шарм-эль-Шейх'],
                    ['origin' => 'MOW', 'destination' => 'HRG', 'name' => 'Москва ↔ Хургада'],
                    ['origin' => 'LED', 'destination' => 'SSH', 'name' => 'Питер ↔ Шарм-эль-Шейх'],
                    ['origin' => 'LED', 'destination' => 'HRG', 'name' => 'Питер ↔ Хургада'],
                    ['origin' => 'AER', 'destination' => 'SSH', 'name' => 'Сочи ↔ Шарм-эль-Шейх'],
                    ['origin' => 'KZN', 'destination' => 'HRG', 'name' => 'Казань ↔ Хургада'],
                ],
            ],

            // === ТРЕНДЫ 2024 ===
            [
                'name' => 'Россия ⇄ Таиланд',
                'country_from' => 'RU',
                'country_to' => 'TH',
                'telegram_channel_id' => '@russia_thailand_flights',
                'settings' => [
                    'days_window' => 5,
                    'min_discount_percent' => 20,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'BKK', 'name' => 'Москва ↔ Бангкок'],
                    ['origin' => 'MOW', 'destination' => 'HKT', 'name' => 'Москва ↔ Пхукет'],
                    ['origin' => 'LED', 'destination' => 'BKK', 'name' => 'Питер ↔ Бангкок'],
                    ['origin' => 'LED', 'destination' => 'HKT', 'name' => 'Питер ↔ Пхукет'],
                    ['origin' => 'VVO', 'destination' => 'BKK', 'name' => 'Владивосток ↔ Бангкок'],
                    ['origin' => 'KHV', 'destination' => 'BKK', 'name' => 'Хабаровск ↔ Бангкок'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Узбекистан',
                'country_from' => 'RU',
                'country_to' => 'UZ',
                'telegram_channel_id' => '@russia_uzbekistan_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 25,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'TAS', 'name' => 'Москва ↔ Ташкент'],
                    ['origin' => 'LED', 'destination' => 'TAS', 'name' => 'Питер ↔ Ташкент'],
                    ['origin' => 'AER', 'destination' => 'TAS', 'name' => 'Сочи ↔ Ташкент'],
                    ['origin' => 'MOW', 'destination' => 'SKD', 'name' => 'Москва ↔ Самарканд'],
                    ['origin' => 'MOW', 'destination' => 'FEG', 'name' => 'Москва ↔ Фергана'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Казахстан',
                'country_from' => 'RU',
                'country_to' => 'KZ',
                'telegram_channel_id' => '@russia_kazakhstan_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 30,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'ALA', 'name' => 'Москва ↔ Алматы'],
                    ['origin' => 'LED', 'destination' => 'ALA', 'name' => 'Питер ↔ Алматы'],
                    ['origin' => 'KZN', 'destination' => 'ALA', 'name' => 'Казань ↔ Алматы'],
                    ['origin' => 'MOW', 'destination' => 'NQZ', 'name' => 'Москва ↔ Астана'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Армения',
                'country_from' => 'RU',
                'country_to' => 'AM',
                'telegram_channel_id' => '@russia_armenia_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 25,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'EVN', 'name' => 'Москва ↔ Ереван'],
                    ['origin' => 'LED', 'destination' => 'EVN', 'name' => 'Питер ↔ Ереван'],
                    ['origin' => 'AER', 'destination' => 'EVN', 'name' => 'Сочи ↔ Ереван'],
                    ['origin' => 'KZN', 'destination' => 'EVN', 'name' => 'Казань ↔ Ереван'],
                    ['origin' => 'UFA', 'destination' => 'EVN', 'name' => 'Уфа ↔ Ереван'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Грузия',
                'country_from' => 'RU',
                'country_to' => 'GE',
                'telegram_channel_id' => '@russia_georgia_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 25,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'TBS', 'name' => 'Москва ↔ Тбилиси'],
                    ['origin' => 'LED', 'destination' => 'TBS', 'name' => 'Питер ↔ Тбилиси'],
                    ['origin' => 'AER', 'destination' => 'TBS', 'name' => 'Сочи ↔ Тбилиси'],
                    ['origin' => 'MOW', 'destination' => 'BUS', 'name' => 'Москва ↔ Батуми'],
                    ['origin' => 'LED', 'destination' => 'BUS', 'name' => 'Питер ↔ Батуми'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Азербайджан',
                'country_from' => 'RU',
                'country_to' => 'AZ',
                'telegram_channel_id' => '@russia_azerbaijan_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 30,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'GYD', 'name' => 'Москва ↔ Баку'],
                    ['origin' => 'LED', 'destination' => 'GYD', 'name' => 'Питер ↔ Баку'],
                    ['origin' => 'AER', 'destination' => 'GYD', 'name' => 'Сочи ↔ Баку'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Китай',
                'country_from' => 'RU',
                'country_to' => 'CN',
                'telegram_channel_id' => '@russia_china_flights',
                'settings' => [
                    'days_window' => 5,
                    'min_discount_percent' => 20,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'PKX', 'name' => 'Москва ↔ Пекин'],
                    ['origin' => 'MOW', 'destination' => 'PVG', 'name' => 'Москва ↔ Шанхай'],
                    ['origin' => 'LED', 'destination' => 'PKX', 'name' => 'Питер ↔ Пекин'],
                    ['origin' => 'VVO', 'destination' => 'PKX', 'name' => 'Владивосток ↔ Пекин'],
                    ['origin' => 'VVO', 'destination' => 'HRB', 'name' => 'Владивосток ↔ Харбин'],
                ],
            ],

            // === ДАЛЬНЕЕ ЗАРУБЕЖЬЕ ===
            [
                'name' => 'Россия ⇄ Шри-Ланка',
                'country_from' => 'RU',
                'country_to' => 'LK',
                'telegram_channel_id' => '@russia_srilanka_flights',
                'settings' => [
                    'days_window' => 5,
                    'min_discount_percent' => 20,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'CMB', 'name' => 'Москва ↔ Коломбо'],
                    ['origin' => 'LED', 'destination' => 'CMB', 'name' => 'Питер ↔ Коломбо'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Мальдивы',
                'country_from' => 'RU',
                'country_to' => 'MV',
                'telegram_channel_id' => '@russia_maldives_flights',
                'settings' => [
                    'days_window' => 5,
                    'min_discount_percent' => 15,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'MLE', 'name' => 'Москва ↔ Мале'],
                    ['origin' => 'LED', 'destination' => 'MLE', 'name' => 'Питер ↔ Мале'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Индия',
                'country_from' => 'RU',
                'country_to' => 'IN',
                'telegram_channel_id' => '@russia_india_flights',
                'settings' => [
                    'days_window' => 5,
                    'min_discount_percent' => 20,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'DEL', 'name' => 'Москва ↔ Дели'],
                    ['origin' => 'MOW', 'destination' => 'BOM', 'name' => 'Москва ↔ Мумбаи'],
                    ['origin' => 'LED', 'destination' => 'DEL', 'name' => 'Питер ↔ Дели'],
                ],
            ],

            // === СНГ и ЕАЭС ===
            [
                'name' => 'Россия ⇄ Киргизия',
                'country_from' => 'RU',
                'country_to' => 'KG',
                'telegram_channel_id' => '@russia_kyrgyzstan_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 30,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'FRU', 'name' => 'Москва ↔ Бишкек'],
                    ['origin' => 'LED', 'destination' => 'FRU', 'name' => 'Питер ↔ Бишкек'],
                    ['origin' => 'AER', 'destination' => 'FRU', 'name' => 'Сочи ↔ Бишкек'],
                    ['origin' => 'SVX', 'destination' => 'FRU', 'name' => 'Екатеринбург ↔ Бишкек'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Таджикистан',
                'country_from' => 'RU',
                'country_to' => 'TJ',
                'telegram_channel_id' => '@russia_tajikistan_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 30,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'DYU', 'name' => 'Москва ↔ Душанбе'],
                    ['origin' => 'LED', 'destination' => 'DYU', 'name' => 'Питер ↔ Душанбе'],
                    ['origin' => 'AER', 'destination' => 'DYU', 'name' => 'Сочи ↔ Душанбе'],
                ],
            ],
            
            [
                'name' => 'Россия ⇄ Беларусь',
                'country_from' => 'RU',
                'country_to' => 'BY',
                'telegram_channel_id' => '@russia_belarus_flights',
                'settings' => [
                    'days_window' => 3,
                    'min_discount_percent' => 35,
                    'show_chart' => true,
                ],
                'routes' => [
                    ['origin' => 'MOW', 'destination' => 'MSQ', 'name' => 'Москва ↔ Минск'],
                    ['origin' => 'LED', 'destination' => 'MSQ', 'name' => 'Питер ↔ Минск'],
                    ['origin' => 'AER', 'destination' => 'MSQ', 'name' => 'Сочи ↔ Минск'],
                    ['origin' => 'KZN', 'destination' => 'MSQ', 'name' => 'Казань ↔ Минск'],
                    ['origin' => 'SVX', 'destination' => 'MSQ', 'name' => 'Екатеринбург ↔ Минск'],
                ],
            ],
        ];

        foreach ($groups as $groupData) {
            $routes = $groupData['routes'] ?? [];
            unset($groupData['routes']);

            $group = MonitorGroup::firstOrCreate(
                ['country_from' => $groupData['country_from'], 'country_to' => $groupData['country_to']],
                $groupData
            );

            foreach ($routes as $routeData) {
                Route::firstOrCreate(
                    [
                        'origin' => $routeData['origin'],
                        'destination' => $routeData['destination'],
                    ],
                    array_merge($routeData, [
                        'monitor_group_id' => $group->id,
                        'is_active' => true,
                    ])
                );
            }

            $this->command->info("Created group: {$group->name} with " . count($routes) . " routes");
        }

        $this->command->newLine();
        $this->command->info('=== TOTAL GROUPS: ' . count($groups) . ' ===');
        $totalRoutes = array_sum(array_map(fn($g) => count($g['routes'] ?? []), $groups));
        $this->command->info('=== TOTAL ROUTES: ' . $totalRoutes . ' ===');
    }
}
