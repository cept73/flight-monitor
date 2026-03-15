<?php

use Illuminate\Support\Facades\Schedule;

// Запускаем проверку каждые 6 часов
Schedule::command('flights:check')->everySixHours();

// Можно добавить дополнительные задачи
// Schedule::command('flights:check --route=1')->hourly();
