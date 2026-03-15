# Flight Monitor — Laravel Edition

Мониторинг цен на авиабилеты на Laravel с прямыми парсерами авиакомпаний.

**Возможности:**
- Группы направлений (Россия ⇄ Турция/ОАЭ/Египет)
- Календарь цен ±3 дня
- Графики цен (PNG)
- Batch-режим: несколько сделок в одном посте

## Архитектура v2: Мульти-канальная с графиками

### Новые возможности
- **Группы направлений** — Россия-Турция, Россия-ОАЭ и т.д.
- **Мульти-канальность** — каждая группа → свой Telegram канал
- **Календарь цен** — сбор цен на ±3 дня
- **Графики** — PNG визуализация цен (GD)

```
MonitorGroup (RU ⇄ TR) ────────────→ Telegram @russia_turkey_flights
    │ Routes: MOW-IST, MOW-AYT...
    │
    └─ Calendar Service (±3 дня)
         │
         ├─ Собираем цены на: [-3, -2, -1, 0, +1, +2, +3] дня
         │
         ├─ ChartGeneratorService (GD)
         │   └─ PNG с графиком цен
         │
         └─ ChannelRouterService
              └─ Отправляем в нужный канал
```

## Установка

```bash
cd flight-monitor-laravel
composer install
cp .env.example .env

# Создать приложение Laravel
php artisan key:generate

# Настроить БД (по умолчанию SQLite)
touch database/database.sqlite

# Запустить миграции и сиды
php artisan migrate --seed
```

## Конфигурация (.env)

```env
AMADEUS_KEY=your_key
AMADEUS_SECRET=your_secret
TELEGRAM_BOT_TOKEN=bot_token
TELEGRAM_CHANNEL_ID=@channel_name
PRICE_THRESHOLD=15000
```

## Команды

### Основные (immediate mode — каждая сделка сразу в канал)

```bash
# Проверка всего с календарями и графиками
php artisan flights:check-all

# Только конкретная группа (Россия-ОАЭ)
php artisan flights:check-all --group=2
php artisan flights:check-all --country-to=AE

# Только конкретный маршрут
php artisan flights:check-all --route=1
```

### Batch mode (накопление + дайджест)

```bash
# Собрать сделки, но не отправлять
php artisan flights:check-all --mode=batch

# Отправить накопленные дайджесты
php artisan digest:send

# Или две команды подряд
php artisan flights:check-all --mode=batch && php artisan digest:send

# Отправить для конкретного канала
php artisan digest:send --channel=@russia_uae_flights
```

### Планировщик (cron)

```bash
# Раз в час собираем сделки
0 * * * * cd /path && php artisan flights:check-all --mode=batch

# Каждые 3 часа отправляем дайджесты
0 */3 * * * cd /path && php artisan digest:send

# Очистка раз в день
0 0 * * * cd /path && php artisan digest:send --cleanup
```

### Настройка групп (14 направлений, 60+ маршрутов)

```bash
# Сидинг всех популярных направлений
php artisan db:seed --class=MonitorGroupSeeder
```

**Категории:**

| Группа | Страна | Канал | Маршруты |
|--------|--------|-------|----------|
| 🇹🇷 Турция | TR | @russia_turkey_flights | MOW↔IST/AYT/DLM/BJV, LED↔IST/AYT, AER↔IST, KZN↔IST, UFA↔IST |
| 🇦🇪 ОАЭ | AE | @russia_uae_flights | MOW↔DXB/AUH/SHJ, LED↔DXB/AUH, AER↔DXB |
| 🇪🇬 Египет | EG | @russia_egypt_flights | MOW↔SSH/HRG, LED↔SSH/HRG, AER↔SSH, KZN↔HRG |
| 🇹🇭 Таиланд | TH | @russia_thailand_flights | MOW/BKK/HKT, LED↔BKK/HKT, VVO↔BKK, KHV↔BKK |
| 🇺🇿 Узбекистан | UZ | @russia_uzbekistan_flights | MOW↔TAS/SKD/FEG, LED/AER↔TAS |
| 🇰🇿 Казахстан | KZ | @russia_kazakhstan_flights | MOW/LED/KZN↔ALA, MOW↔NQZ |
| 🇦🇲 Армения | AM | @russia_armenia_flights | MOW/LED/AER/KZN/UFA↔EVN |
| 🇬🇪 Грузия | GE | @russia_georgia_flights | MOW/LED/AER↔TBS, MOW/LED↔BUS |
| 🇦🇿 Азербайджан | AZ | @russia_azerbaijan_flights | MOW/LED/AER↔GYD |
| 🇨🇳 Китай | CN | @russia_china_flights | MOW↔PKX/PVG, LED/VVO↔PKX, VVO↔HRB |
| 🇱🇰 Шри-Ланка | LK | @russia_srilanka_flights | MOW/LED↔CMB |
| 🇲🇻 Мальдивы | MV | @russia_maldives_flights | MOW/LED↔MLE |
| 🇮🇳 Индия | IN | @russia_india_flights | MOW↔DEL/BOM, LED↔DEL |
| 🇰🇬 Киргизия | KG | @russia_kyrgyzstan_flights | MOW/LED/AER/SVX↔FRU |
| 🇹🇯 Таджикистан | TJ | @russia_tajikistan_flights | MOW/LED/AER↔DYU |
| 🇧🇾 Беларусь | BY | @russia_belarus_flights | MOW/LED/AER/KZN/SVX↔MSQ |

```bash
# Добавить свою группу
tinker
>>> App\Models\MonitorGroup::create([
    'name' => 'Россия ⇄ ОАЭ',
    'country_from' => 'RU',
    'country_to' => 'AE',
    'telegram_channel_id' => '@russia_uae_flights',
    'settings' => [
        'days_window' => 3,           # ±3 дня для календаря
        'min_discount_percent' => 30, # Минимальная скидка для уведомления
        'show_chart' => true,          # Показывать график
    ]
])
```

### Несколько направлений в один канал

```bash
# Просто укажи одинаковый telegram_channel_id для разных групп:
tinker
>>> App\Models\MonitorGroup::create([
    'name' => 'Популярные направления (#1)',
    'country_from' => 'RU',
    'country_to' => 'TR',
    'telegram_channel_id' => '@popular_flights',  # Общий канал
])
>>> App\Models\MonitorGroup::create([
    'name' => 'Популярные направления (#2)',
    'country_from' => 'RU',
    'country_to' => 'AE',
    'telegram_channel_id' => '@popular_flights',  # Тот же канал!
])

# Теперь в @popular_flights приходят и Турция, и ОАЭ
```

### Пример дайджеста в Telegram

```
🔥 Россия ⇄ ОАЭ
📍 Найдены выгодные направления:

1️⃣ Москва ↔ Дубай
   💰 18 500 ₽ (FlyDubai)
   📅 15.02 → 22.02
   🎯 30% ниже средней, источник: pobeda_api

2️⃣ Питер ↔ Дубай  
   💰 21 300 ₽ (Emirates)
   📅 14.02 → 21.02
   🎯 новый минимум, источник: amadeus

3️⃣ Москва ↔ Абу-Даби
   💰 19 800 ₽ (Etihad)
   📅 16.02 → 23.02
   🎯 ниже порога (20000)

🔗 Нажмите на направление для поиска билетов
#авиабилеты #оаэ #дубай
```

### Тестирование вручную

```bash
php artisan tinker

# Тест Pobeda parser
$parser = new App\Services\Parsers\PobedaParser(app(App\Services\HttpClientService::class));
$route = App\Models\Route::first();
$parser->search($route, '2024-02-15');
```

## Планировщик

```bash
# Добавить в crontab (crontab -e)
* * * * * cd /path/to/flight-monitor-laravel && php artisan schedule:run >> /dev/null 2>&1
```

Или запускать вручную/через Supervisor.

## Структура

```
app/
├── Console/
│   └── Commands/
│       └── CheckFlights.php    # Основная команда
├── Models/
│   ├── Route.php                # Маршруты
│   └── Price.php                # История цен
└── Services/
    ├── AmadeusService.php       # Работа с API
    ├── DealAnalyzer.php         # Логика "сделок"
    └── TelegramService.php      # Отправка в TG
database/
├── migrations/                  # Таблицы routes и prices
└── seeders/
    └── RouteSeeder.php          # Начальные маршруты
```

## Структура (обновленная)

```
app/
├── Console/Commands/
│   ├── CheckFlights.php              # Только Amadeus
│   ├── CheckFlightsWithParsers.php   # Amadeus + парсеры
│   ├── TestParser.php                # Тестирование
│   └── StartBrowserParser.php        # Puppeteer
├── Contracts/
│   └── FlightParserInterface.php     # Интерфейс парсеров
├── Models/
│   ├── Route.php
│   └── Price.php                     # С source и external_link
└── Services/
    ├── AmadeusService.php
    ├── HttpClientService.php         # HTTP с retry
    ├── ParserManager.php             # Менеджер парсеров
    ├── Parsers/
    │   ├── BasePuppeteerParser.php   # База для браузерных
    │   ├── PobedaParser.php          # Победа (HTTP + API)
    │   └── TurkishParser.php         # Turkish Airlines
    └── TelegramService.php
puppeteer/
├── pobeda-scraper.js                 # Puppeteer для Pobeda
└── README.md
```

## Добавление нового парсера (OCP)

### 1. HTTP/API парсер

```php
<?php
namespace App\Services\Parsers;

use App\Contracts\FlightParserInterface;
use App\DTOs\FlightOfferDTO;
use App\Models\Route;
use App\Services\HttpClientService;

class AeroParser implements FlightParserInterface
{
    public function __construct(
        private readonly HttpClientService $http
    ) {}

    public function getName(): string 
    {
        return 'Aero Airlines';
    }

    public function supports(Route $route): bool 
    {
        return in_array($route->origin, ['VKO', 'LED'], true);
    }

    /**
     * @return array<FlightOfferDTO>
     */
    public function search(Route $route, string $departureDate, ?string $returnDate = null): array
    {
        $response = $this->http->get('https://api.aero.com/flights', [], [
            'origin' => $route->origin,
            'date' => $departureDate,
        ]);

        return array_map(
            fn ($item) => new FlightOfferDTO(
                price: (float) $item['price'],
                currency: 'RUB',
                airline: 'Aero',
                source: 'aero_api'
            ),
            $response['flights'] ?? []
        );
    }
}
```

### 2. Регистрация

В `ParserManager::bootParsers()`:

```php
$this->parsers[] = new AeroParser($this->http);
```

### 3. Стратегия парсинга (если сложный API)

Если нужны разные стратегии парсинга (API → HTML → Puppeteer):

```php
class AeroParser {
    public function __construct(
        private HttpClientService $http,
        private AeroApiParser $apiParser,    // SRP: только API
        private AeroHtmlParser $htmlParser,  // SRP: только HTML
    ) {}
}
```

Смотри `PobedaParser` как референс.

## Монетизация

1. **Партнёрские ссылки** — добавить `?marker=YOUR_ID` в `generateSearchLink()`
2. **Премиум-канал** — быстрые уведомления за подписку
3. **Реклама** — после накопления базы подписчиков

## Логи

```bash
# Просмотр логов
tail -f storage/logs/laravel.log

# Фильтр только сделок
grep "Deal found" storage/logs/laravel.log
```
