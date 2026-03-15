<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * Puppeteer-based парсер для тяжелых сайтов
 * Требует: npm install puppeteer
 */
class StartBrowserParser extends Command
{
    protected $signature = 'browser:parse 
                            {url : URL для парсинга}
                            {--selector= : CSS селектор для ожидания}
                            {--wait=5000 : Время ожидания загрузки (мс)}';
    
    protected $description = 'Парсинг через Puppeteer браузер';

    public function handle(): int
    {
        $url = $this->argument('url');
        $selector = $this->option('selector');
        $wait = $this->option('wait');

        $script = $this->generatePuppeteerScript($url, $selector, $wait);
        $tempFile = tempnam(sys_get_temp_dir(), 'puppeteer_') . '.js';
        file_put_contents($tempFile, $script);

        $this->info("Starting browser for: {$url}");

        $process = new Process(['node', $tempFile]);
        $process->setTimeout(60);
        $process->run();

        unlink($tempFile);

        if (!$process->isSuccessful()) {
            $this->error("Browser parsing failed: " . $process->getErrorOutput());
            return 1;
        }

        $output = $process->getOutput();
        $data = json_decode($output, true);

        if ($data) {
            $this->info("Parsed data:");
            print_r($data);
        } else {
            $this->info("Raw output:\n{$output}");
        }

        return 0;
    }

    private function generatePuppeteerScript(string $url, ?string $selector, int $wait): string
    {
        return <<<JS
const puppeteer = require('puppeteer');

(async () => {
    const browser = await puppeteer.launch({
        headless: 'new',
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    
    try {
        const page = await browser.newPage();
        await page.setViewport({ width: 1366, height: 768 });
        await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        
        await page.goto('{$url}', { waitUntil: 'networkidle2', timeout: 30000 });
        
        {$this->generateWaitCode($selector, $wait)}
        
        // Собираем данные о ценах
        const prices = await page.evaluate(() => {
            const results = [];
            
            // Пробуем найти цены по common селекторам
            const selectors = [
                '[data-price]',
                '.price',
                '[class*="price"]',
                '[class*="cost"]',
                '.tariff-price',
                '.flight-price'
            ];
            
            for (const sel of selectors) {
                const elements = document.querySelectorAll(sel);
                elements.forEach(el => {
                    const text = el.textContent || el.getAttribute('data-price');
                    const price = parseFloat(text?.replace(/[^0-9.]/g, ''));
                    if (price > 0) {
                        results.push({
                            price: price,
                            text: text.trim(),
                            selector: sel
                        });
                    }
                });
            }
            
            return results;
        });
        
        console.log(JSON.stringify(prices, null, 2));
        
    } catch (e) {
        console.error('Error:', e.message);
        process.exit(1);
    } finally {
        await browser.close();
    }
})();
JS;
    }

    private function generateWaitCode(?string $selector, int $wait): string
    {
        if ($selector) {
            return "await page.waitForSelector('{$selector}', { timeout: {$wait} });";
        }
        return "await new Promise(r => setTimeout(r, {$wait}));";
    }
}
