# 🚀 Production Deployment Guide

## Quick Start (5 minutes)

### 1. Server Requirements
- PHP 8.1+
- SQLite3 extension (или MySQL/PostgreSQL)
- GD extension (для графиков)
- Node.js 16+ (для Puppeteer)
- Composer

### 2. Deployment Steps

```bash
# Clone repository
git clone https://github.com/YOUR_USERNAME/flight-monitor-laravel.git
cd flight-monitor-laravel

# Install PHP dependencies
composer install --no-dev --optimize-autoloader

# Install Node.js dependencies (для Puppeteer)
npm install --production

# Create environment
cp .env.example .env
php artisan key:generate

# Setup database
touch database/database.sqlite
php artisan migrate --force

# Seed data
php artisan db:seed --class=MonitorGroupSeeder

# Setup permissions
chmod -R 775 storage bootstrap/cache
chmod 664 database/database.sqlite

# Setup cron
crontab -e
```

### 3. Cron Jobs

Add to crontab (`crontab -e`):

```bash
# Основной сбор цен (каждый час)
0 * * * * cd /path/to/flight-monitor-laravel && php artisan flights:check-all --mode=batch >> storage/logs/cron.log 2>&1

# Отправка дайджестов (утром, днём, вечером)
0 9,15,21 * * * cd /path/to/flight-monitor-laravel && php artisan digest:send >> storage/logs/digest.log 2>&1

# Очистка старых записей (ночью)
0 2 * * * cd /path/to/flight-monitor-laravel && php artisan digest:send --cleanup >> storage/logs/cleanup.log 2>&1

# Ежедневный отчёт
0 8 * * * cd /path/to/flight-monitor-laravel && php artisan tinker --execute="echo 'Active routes: ' . App\Models\Route::where('is_active', true)->count() . PHP_EOL;"
```

### 4. Environment Configuration

Required in `.env`:
```env
APP_ENV=production
APP_DEBUG=false

AMADEUS_KEY=your_key_here
AMADEUS_SECRET=your_secret_here

TELEGRAM_BOT_TOKEN=your_token_here
```

### 5. Testing

```bash
# Test parsers
php artisan parser:test pobeda --route=1

# Test channel
php artisan tinker
>>> app(\App\Services\TelegramService::class)->postDigest("Test message", "@your_channel")

# Manual check
php artisan flights:check-all --country-to=AE --limit=1
```

## 📊 Monitoring

Check logs:
```bash
tail -f storage/logs/laravel.log
tail -f storage/logs/cron.log
grep "Deal found" storage/logs/laravel.log
```

## 🔒 Security

- Never commit `.env`
- Keep `APP_DEBUG=false` in production
- Restrict `storage/` and `bootstrap/cache` permissions
- Use HTTPS for webhooks if needed

## 📈 Scaling

When you need more:
1. Switch to MySQL/PostgreSQL
2. Use Redis for cache/queue
3. Move to dedicated server/VPS
4. Add monitoring (Laravel Telescope, Sentry)
