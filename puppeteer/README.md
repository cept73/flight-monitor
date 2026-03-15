# Puppeteer Scapers

Браузерные парсеры для сайтов с защитой от ботов.

## Установка

```bash
cd flight-monitor-laravel
npm install
```

Требуется Node.js 16+ и Puppeteer (скачивает Chromium автоматически).

## Использование

### Pobeda Airlines

```bash
# Через Laravel команду
php artisan browser:parse "https://ticket.pobeda.aero/websky/?origin-city-code=VKO&destination-city-code=IST&date=2024-02-15"

# Или напрямую
node puppeteer/pobeda-scraper.js VKO IST 2024-02-15
```

### Другие сайты

```bash
php artisan browser:parse "https://example.com/flights" --selector=".price-value" --wait=3000
```

## Интеграция с парсерами

В `PobedaParser.php` есть fallback: если HTTP API не работает,
автоматически вызывается `pobeda-scraper.js` через `exec()`.

## Добавление нового парсера

1. Создать `puppeteer/{name}-scraper.js`
2. Наследовать `app/Services/Parsers/BasePuppeteerParser.php`
3. Реализовать абстрактные методы

## Прокси (для продакшена)

Если IP банят, добавьте в скрипт:

```javascript
const browser = await puppeteer.launch({
    args: [
        '--proxy-server=http://user:pass@proxy:port'
    ]
});
```

## Отладка

```bash
# Видимый браузер (не headless)
headless: false

# Сохранение скриншота
await page.screenshot({ path: 'debug.png', fullPage: true });
```
