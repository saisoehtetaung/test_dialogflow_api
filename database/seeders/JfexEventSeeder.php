<?php

namespace Database\Seeders;

use App\Models\Booth;
use App\Models\Event;
use Illuminate\Database\Seeder;

class JfexEventSeeder extends Seeder
{
    public function run(): void
    {
        $event = Event::query()->updateOrCreate(
            ['slug' => 'jfex-summer-2026'],
            [
                'name' => 'JFEX SUMMER — International Food & Beverage Business Week',
                'short_name' => 'JFEX / J-FEX',
                'edition' => '8th International Food & Beverage Business Week',
                'organizer' => 'RX Japan (GK)',
                'description' => <<<'DESC'
700 companies exhibiting! A trade show where carefully selected food and beverages gather — discover unique, compelling products you won't find anywhere else.

In this era of rising prices, product differentiation, private brand development, and finding new suppliers are the keys to success. JFEX brings together 700 passionate companies from Japan and around the world.

JFEX is composed of 5 specialized zones:
- Processed Foods EXPO: frozen foods, confectionery, health foods, and more
- Wine & Spirits EXPO: craft alcohol to non-alcoholic beverages
- Premium Foods EXPO: high-grade foods, gift items, and specialty products
- Fresh Foods EXPO: agricultural, livestock, and marine products
- Inbound Foods EXPO: souvenirs, halal foods, and products for international visitors

Registration is open. Free registration until Friday, June 19, 18:00 (JST). After that, admission fee is ¥5,000 (tax included). VIP registration includes lounge access for buyers and purchasing decision-makers.

Pre-register to eliminate wait time: register online, print the badge from email, and bring it to enter directly. On-site printing is available with QR code if needed.

Nearest stations: Rinkai Line Kokusai-Tenjijo (~7 min walk), Yurikamome Tokyo Big Sight (~3 min walk).

This is a B2B business meeting event. General consumers should refrain from attending.
DESC,
                'venue' => 'Tokyo Big Sight',
                'venue_address' => '〒135-0063 3-11-1 Ariake, Koto-ku, Tokyo',
                'opening_hours' => '10:00–17:00 daily',
                'starts_at' => '2026-06-24 10:00:00',
                'ends_at' => '2026-06-26 17:00:00',
                'contact_phone' => '048-233-9478',
                'contact_email' => 'jfex.jp@rxglobal.com',
                'registration_url' => 'https://www.jfex.jp/sum/ja-jp/register.html?cat=visitor',
                'vip_registration_url' => 'https://www.jfex.jp/sum/ja-jp/register.html?cat=vip-visitor',
                'seminar_url' => 'https://biz.q-pass.jp/f/13320/jfex_seminar?cid=lp',
                'expected_exhibitors' => 700,
                'expected_products' => '6,500+',
                'participating_regions' => '20+ countries and regions',
            ],
        );

        $booths = [
            [
                'name' => 'Taiheiyo Boeki Co., Ltd.',
                'code' => 'PS-01',
                'floor_zone' => 'Product Showcase',
                'description' => 'Importer and distributor of premium food and beverage products from Japan and overseas.',
                'featured_products' => 'Satis Dei White (Spanish Sauvignon Blanc); Wagyu Beef',
            ],
            [
                'name' => 'The Spirits Workshop Limited',
                'code' => 'PS-02',
                'floor_zone' => 'Product Showcase',
                'description' => 'New Zealand craft spirits producer specializing in barrel-aged single malt whisky.',
                'featured_products' => 'Divergence Whisky Otago Pinot Barrel — long-aged in Pinot casks with sweet malt, fruit notes, and gentle oak',
            ],
            [
                'name' => 'Hakuichi Co., Ltd.',
                'code' => 'PS-03',
                'floor_zone' => 'Product Showcase',
                'description' => 'Gold leaf products for food presentation and decoration.',
                'featured_products' => 'Stardust A — brilliantly coated gold leaf in coarse, fine, and powder grades; resists scattering',
            ],
            [
                'name' => 'TRUE DELICIOUS CORPORATION',
                'code' => 'PS-04',
                'floor_zone' => 'Product Showcase',
                'description' => 'Ready-to-eat Korean-style kimbap for quick meals.',
                'featured_products' => 'Frozen Kimbap (SPICY KIMBAP) — Hokkaido pumpkin spicy oden flavor; kimchi & tuna mayo',
            ],
            [
                'name' => 'Shimizu Foods Co., Ltd.',
                'code' => 'PS-05',
                'floor_zone' => 'Product Showcase',
                'description' => 'Prepared chilled soups and food products.',
                'featured_products' => 'Chilled Delicious Soup — Hokkaido Pumpkin — rich, creamy soup with natural sweetness and fresh cream',
            ],
            [
                'name' => 'Neighborhood Co., Ltd.',
                'code' => 'PS-06',
                'floor_zone' => 'Product Showcase',
                'description' => 'Natural fruit juice products from whole-pressed fruit.',
                'featured_products' => 'Whole-Pressed Mandarin Orange Juice — 100% straight juice with pulpy texture',
            ],
            [
                'name' => 'MK Trading',
                'code' => 'JFE-01',
                'floor_zone' => 'Japanese Food Export EXPO',
                'description' => 'Japanese craft liqueurs and spirits for international markets.',
                'featured_products' => 'CRAFT LIQUEUR Kumano (Gin Umeshu) / Whisky-Finished Umeshu',
            ],
            [
                'name' => 'E.B.S. Trade Co., Ltd.',
                'code' => 'JFE-02',
                'floor_zone' => 'Japanese Food Export EXPO',
                'description' => 'Premium Japanese sake for export and domestic inbound tourism.',
                'featured_products' => 'Tenkyu Suiu Junmai Daiginjo',
            ],
            [
                'name' => 'Chiran Tea Garden Co., Ltd.',
                'code' => 'JFE-03',
                'floor_zone' => 'Japanese Food Export EXPO',
                'description' => 'Organic Japanese matcha producer from Kagoshima.',
                'featured_products' => 'Japanese Domestic Organic Matcha',
            ],
            [
                'name' => 'Shippio Inc.',
                'code' => 'IFL-01',
                'floor_zone' => 'International Food Logistics EXPO (Food LogiX)',
                'description' => 'International logistics data platform for food importers and exporters.',
                'featured_products' => 'Logistics data platform that visualizes international logistics in one place',
            ],
            [
                'name' => 'Kawanishi Warehouse Co., Ltd.',
                'code' => 'IFL-02',
                'floor_zone' => 'International Food Logistics EXPO (Food LogiX)',
                'description' => 'Warehousing and logistics services across Japan, North America, and ASEAN.',
                'featured_products' => 'Product labeling, export customs clearance, animal quarantine and various inspections',
            ],
            [
                'name' => 'Cathay Pacific Airways',
                'code' => 'IFL-03',
                'floor_zone' => 'International Food Logistics EXPO (Food LogiX)',
                'description' => 'Temperature-controlled air cargo for perishable food products worldwide.',
                'featured_products' => 'Temperature-controlled air transport for perishables — certified management, ~100 cities from Japan',
            ],
            [
                'name' => 'New Japan Certification Association',
                'code' => 'IFL-04',
                'floor_zone' => 'International Food Logistics EXPO (Food LogiX)',
                'description' => 'Registered inspection body for import/export food testing and export compliance consulting.',
                'featured_products' => 'Import/export food testing and analysis; export support consultations per country regulations',
            ],
        ];

        foreach ($booths as $booth) {
            Booth::query()->updateOrCreate(
                ['event_id' => $event->id, 'code' => $booth['code']],
                $booth,
            );
        }
    }
}
