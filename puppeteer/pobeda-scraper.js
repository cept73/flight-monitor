/**
 * Puppeteer скрипт для pobeda.aero
 * Используется когда HTTP API не доступен
 */

const puppeteer = require('puppeteer-extra');
const StealthPlugin = require('puppeteer-extra-plugin-stealth');

puppeteer.use(StealthPlugin());

async function scrapePobeda(origin, destination, date) {
    const browser = await puppeteer.launch({
        headless: 'new',
        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
            '--disable-accelerated-2d-canvas',
            '--disable-gpu'
        ]
    });

    try {
        const page = await browser.newPage();
        
        // Маскируемся под обычный браузер
        await page.setViewport({ width: 1366, height: 768 });
        await page.evaluateOnNewDocument(() => {
            Object.defineProperty(navigator, 'webdriver', { get: () => undefined });
        });

        const url = `https://ticket.pobeda.aero/websky/?origin-city-code=${origin}&destination-city-code=${destination}&date=${date}&adults=1&children=0&infants=0&direction-type=one-way`;
        
        console.error(`Navigating to: ${url}`);
        
        await page.goto(url, { 
            waitUntil: 'networkidle2',
            timeout: 60000 
        });

        // Ждём загрузки результатов
        await page.waitForTimeout(5000);

        // Пробуем закрыть куки-баннер если есть
        try {
            await page.click('[data-testid="accept-cookies"], .cookie-accept, #accept-cookies');
            await page.waitForTimeout(1000);
        } catch (e) {
            // Не критично
        }

        // Собираем данные
        const flights = await page.evaluate(() => {
            const results = [];
            
            // Ищем карточки рейсов
            const flightCards = document.querySelectorAll(
                '[data-testid="flight-card"], ' +
                '.flight-card, ' +
                '[class*="flight"][class*="card"], ' +
                '.tariff-card'
            );

            flightCards.forEach(card => {
                try {
                    const priceEl = card.querySelector(
                        '[data-testid="price"], ' +
                        '.price-value, ' +
                        '[class*="price"][class*="value"], ' +
                        '.tariff-price'
                    );
                    
                    const timeEl = card.querySelector(
                        '[data-testid="departure-time"], ' +
                        '.departure-time, ' +
                        '.flight-time'
                    );
                    
                    const flightNumEl = card.querySelector(
                        '[data-testid="flight-number"], ' +
                        '.flight-number'
                    );

                    if (priceEl) {
                        const priceText = priceEl.textContent || '';
                        const price = parseFloat(priceText.replace(/[^\d]/g, ''));
                        
                        if (price > 0) {
                            results.push({
                                price: price,
                                currency: 'RUB',
                                departure: timeEl?.textContent?.trim() || null,
                                flight_number: flightNumEl?.textContent?.trim() || null,
                                source: 'pobeda_puppeteer'
                            });
                        }
                    }
                } catch (e) {
                    console.error('Card parse error:', e);
                }
            });

            // Fallback: ищем любые цены
            if (results.length === 0) {
                const allPrices = document.querySelectorAll('[class*="price"], [class*="cost"]');
                allPrices.forEach(el => {
                    const text = el.textContent || '';
                    const match = text.match(/(\d[\d\s]*)/);
                    if (match) {
                        const price = parseFloat(match[1].replace(/\s/g, ''));
                        if (price > 1000 && price < 1000000) {
                            results.push({
                                price: price,
                                currency: 'RUB',
                                source: 'pobeda_puppeteer_fallback',
                                raw: text.trim()
                            });
                        }
                    }
                });
            }

            return results;
        });

        console.log(JSON.stringify(flights));
        return flights;

    } catch (error) {
        console.error('Scraper error:', error.message);
        process.exit(1);
    } finally {
        await browser.close();
    }
}

// CLI入口
const [,, origin, destination, date] = process.argv;

if (!origin || !destination || !date) {
    console.error('Usage: node pobeda-scraper.js VKO IST 2024-02-15');
    process.exit(1);
}

scrapePobeda(origin, destination, date);
