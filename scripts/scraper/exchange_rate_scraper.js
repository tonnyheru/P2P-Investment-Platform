/**
 * Exchange Rate Scraper — Node.js
 * Scrape kurs dari Google Finance (tidak pakai ready-made API, sesuai requirement)
 *
 * Usage: node exchange_rate_scraper.js IDR MYR
 * Output: JSON ke stdout, e.g. {"rate":"0.00029012","source":"google_finance","from":"IDR","to":"MYR"}
 */

const https = require('https');

const [, , FROM, TO] = process.argv;

if (!FROM || !TO) {
    process.stderr.write('Usage: node exchange_rate_scraper.js FROM TO\n');
    process.exit(1);
}

/**
 * Scrape kurs dari Google Finance search result.
 * Google Finance menampilkan kurs di JSON-LD atau meta tag di halaman,
 * kita parse response HTML-nya.
 */
function scrapeGoogleFinance(from, to) {
    return new Promise((resolve, reject) => {
        const pair = `${from}-${to}`;
        const url = `https://www.google.com/finance/quote/${pair}?hl=en`;
        const options = {
            headers: {
                'User-Agent': 'Mozilla/5.0 (compatible; RateScraper/1.0)',
                'Accept-Language': 'en-US,en;q=0.9',
            },
        };

        https.get(url, options, (res) => {
            let body = '';
            res.on('data', chunk => body += chunk);
            res.on('end', () => {
                // Google Finance menyimpan kurs di data-last-price attribute
                // atau di JSON embedded di script tag
                const match = body.match(/data-last-price="([\d.]+)"/);
                if (match && match[1]) {
                    resolve({ rate: match[1], source: 'google_finance' });
                    return;
                }

                // Fallback: cari di JSON-LD
                const jsonMatch = body.match(/"price":\s*"([\d.]+)"/);
                if (jsonMatch && jsonMatch[1]) {
                    resolve({ rate: jsonMatch[1], source: 'google_finance_jsonld' });
                    return;
                }

                reject(new Error(`Tidak bisa parse kurs ${from}→${to} dari Google Finance`));
            });
        }).on('error', reject);
    });
}

/**
 * Fallback: scrape dari Wise (transferwise) public rate page
 */
function scrapeWise(from, to) {
    return new Promise((resolve, reject) => {
        const url = `https://wise.com/gb/currency-converter/${from.toLowerCase()}-to-${to.toLowerCase()}-rate`;
        const options = {
            headers: { 'User-Agent': 'Mozilla/5.0 (compatible; RateScraper/1.0)' },
        };

        https.get(url, options, (res) => {
            let body = '';
            res.on('data', chunk => body += chunk);
            res.on('end', () => {
                // Wise menyimpan rate di __NEXT_DATA__ JSON
                const match = body.match(/"rate":([\d.]+)/);
                if (match && match[1]) {
                    resolve({ rate: match[1], source: 'wise' });
                    return;
                }
                reject(new Error(`Tidak bisa parse kurs ${from}→${to} dari Wise`));
            });
        }).on('error', reject);
    });
}

async function main() {
    let result = null;

    // Coba Google Finance dulu
    try {
        result = await scrapeGoogleFinance(FROM, TO);
    } catch (e) {
        process.stderr.write(`Google Finance gagal: ${e.message}\n`);
    }

    // Fallback ke Wise
    if (!result) {
        try {
            result = await scrapeWise(FROM, TO);
        } catch (e) {
            process.stderr.write(`Wise gagal: ${e.message}\n`);
        }
    }

    if (!result) {
        process.stderr.write(`Semua sumber scraping gagal untuk ${FROM}→${TO}\n`);
        process.exit(1);
    }

    // Output JSON ke stdout — akan dibaca oleh Laravel command
    process.stdout.write(JSON.stringify({
        rate: result.rate,
        source: result.source,
        from: FROM,
        to: TO,
    }));
}

main();