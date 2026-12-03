<?php

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RmaStatus;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\ProductBundleItem;
use App\Models\ProductImage;
use App\Models\ProductQuestion;
use App\Models\ProductReview;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use App\Models\RmaRequest;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Voucher;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ElectronicsCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@voltara.id'],
            [
                'name' => 'Raka Pratama (Admin)',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'phone' => '081190001122',
                'email_verified_at' => now(),
            ],
        );

        $customer = User::updateOrCreate(
            ['email' => 'budi@voltara.id'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => UserRole::Customer,
                'phone' => '081234567890',
                'loyalty_points' => 2450,
                'email_verified_at' => now(),
            ],
        );

        $addressHome = UserAddress::firstOrCreate(
            ['user_id' => $customer->id, 'label' => 'Rumah Utama'],
            [
                'recipient_name' => 'Budi Santoso',
                'phone' => '081234567890',
                'province' => 'DKI Jakarta',
                'city' => 'Jakarta Selatan',
                'district' => 'Kebayoran Baru',
                'postal_code' => '12160',
                'street_address' => 'Jl. Senopati Raya No. 88, Blok C2',
                'courier_note' => 'Titip satpam jika tidak ada di rumah',
                'is_default' => true,
            ],
        );

        UserAddress::firstOrCreate(
            ['user_id' => $customer->id, 'label' => 'Kantor'],
            [
                'recipient_name' => 'Budi Santoso',
                'phone' => '081234567890',
                'province' => 'DKI Jakarta',
                'city' => 'Jakarta Pusat',
                'district' => 'Menteng',
                'postal_code' => '10310',
                'street_address' => 'Menara Thamrin Lt. 14, Jl. M.H. Thamrin Kav. 3',
                'courier_note' => 'Hubungi WA saat tiba di lobby',
                'is_default' => false,
            ],
        );

        $categoriesData = [
            ['name' => 'Laptop & Ultrabook', 'slug' => 'laptop-ultrabook', 'icon' => 'laptop', 'description' => 'Laptop produktivitas, ultrabook tipis, dan workstation kreator.'],
            ['name' => 'Smartphone & Tablet', 'slug' => 'smartphone-tablet', 'icon' => 'smartphone', 'description' => 'Flagship 5G, tablet stylus pro, dan perangkat mobile terbaru.'],
            ['name' => 'Audio & Hi-Fi', 'slug' => 'audio-hifi', 'icon' => 'headphones', 'description' => 'Headphone ANC, TWS flagship, DAC/Amp, dan speaker studio.'],
            ['name' => 'Monitor & Display', 'slug' => 'monitor-display', 'icon' => 'monitor', 'description' => 'Monitor OLED, 4K HDR untuk desainer, dan layar gaming 240Hz.'],
            ['name' => 'Komponen PC & GPU', 'slug' => 'komponen-pc-gpu', 'icon' => 'cpu', 'description' => 'Kartu grafis RTX, prosesor, SSD NVMe Gen4/Gen5, dan PSU modular.'],
            ['name' => 'Periferal Gaming', 'slug' => 'periferal-gaming', 'icon' => 'keyboard', 'description' => 'Keyboard mechanical custom, mouse esports ringan, dan controller.'],
            ['name' => 'Kamera & Kreator', 'slug' => 'kamera-kreator', 'icon' => 'camera', 'description' => 'Kamera mirrorless, lensa prime, gimbal, dan lighting studio.'],
            ['name' => 'Smart Power & IoT', 'slug' => 'smart-power-iot', 'icon' => 'battery-charging', 'description' => 'Powerbank GaN 140W, charger multi-port, UPS, dan smart hub.'],
        ];

        $categories = [];
        foreach ($categoriesData as $index => $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'icon' => $cat['icon'],
                    'description' => $cat['description'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        $brandsData = [
            ['name' => 'Apple', 'slug' => 'apple', 'country' => 'Amerika Serikat', 'warranty_support_info' => 'Garansi Resmi iBox / Digimap Indonesia'],
            ['name' => 'ASUS ROG', 'slug' => 'asus-rog', 'country' => 'Taiwan', 'warranty_support_info' => 'ASUS VIP Perfect Warranty 2 Tahun'],
            ['name' => 'Sony', 'slug' => 'sony', 'country' => 'Jepang', 'warranty_support_info' => 'Garansi Resmi Sony Indonesia 1 Tahun'],
            ['name' => 'Samsung', 'slug' => 'samsung', 'country' => 'Korea Selatan', 'warranty_support_info' => 'Samsung Electronics Indonesia (SEIN)'],
            ['name' => 'LG', 'slug' => 'lg', 'country' => 'Korea Selatan', 'warranty_support_info' => 'Garansi Panel & Service LG Indonesia 3 Tahun'],
            ['name' => 'Logitech', 'slug' => 'logitech', 'country' => 'Swiss', 'warranty_support_info' => 'Garansi Resmi Logitech G Indonesia 2 Tahun'],
            ['name' => 'Keychron', 'slug' => 'keychron', 'country' => 'Hong Kong', 'warranty_support_info' => 'Garansi Distributor Resmi 1 Tahun'],
            ['name' => 'Anker', 'slug' => 'anker', 'country' => 'Tiongkok', 'warranty_support_info' => 'Anker Indonesia Replacement Warranty 18 Bulan'],
        ];

        $brands = [];
        foreach ($brandsData as $brand) {
            $brands[$brand['slug']] = Brand::updateOrCreate(
                ['slug' => $brand['slug']],
                [
                    'name' => $brand['name'],
                    'country' => $brand['country'],
                    'warranty_support_info' => $brand['warranty_support_info'],
                    'is_official' => true,
                    'is_active' => true,
                ],
            );
        }

        $productsCatalog = [
            [
                'slug' => 'macbook-pro-14-m4-pro',
                'name' => 'MacBook Pro 14" M4 Pro (2025)',
                'category' => 'laptop-ultrabook',
                'brand' => 'apple',
                'sku_prefix' => 'APL-MBP14',
                'image' => '/images/products/laptop.svg',
                'warranty_months' => 12,
                'warranty_type' => 'Garansi Resmi Apple Indonesia (iBox/Digimap)',
                'weight_grams' => 1600,
                'is_featured' => true,
                'sold_count' => 142,
                'short_description' => 'Chip Apple M4 Pro 12-core CPU, layar Liquid Retina XDR 120Hz, baterai hingga 22 jam.',
                'description' => 'MacBook Pro 14 inci dengan chip M4 Pro dirancang untuk developer, video editor 4K/8K, dan insinyur AI. Dilengkapi layar Liquid Retina XDR berteknologi ProMotion 120Hz dengan kecerahan puncak 1600 nits, tiga port Thunderbolt 5, HDMI, slot SDXC, serta MagSafe 3.',
                'variants' => [
                    ['sku' => 'MBP14-M4P-24-512-SB', 'name' => 'Space Black • 24GB / 512GB', 'attributes' => ['Warna' => 'Space Black', 'RAM' => '24GB', 'Storage' => '512GB SSD'], 'price' => 32999000, 'compare_at_price' => 34999000, 'cost_price' => 28500000, 'stock' => 14, 'is_default' => true],
                    ['sku' => 'MBP14-M4P-24-1TB-SV', 'name' => 'Silver • 24GB / 1TB', 'attributes' => ['Warna' => 'Silver', 'RAM' => '24GB', 'Storage' => '1TB SSD'], 'price' => 36499000, 'compare_at_price' => 38499000, 'cost_price' => 31500000, 'stock' => 7, 'is_default' => false],
                ],
                'specs' => [
                    ['Performa', 'Prosesor / Chipset', 'Apple M4 Pro (12-Core CPU, 16-Core GPU)', true],
                    ['Performa', 'Memori RAM', '24GB Unified Memory', true],
                    ['Layar', 'Panel & Resolusi', '14.2" Liquid Retina XDR (3024 x 1964) 120Hz', true],
                    ['Konektivitas', 'Port I/O', '3x Thunderbolt 5, HDMI 2.1, SDXC, MagSafe 3', false],
                    ['Baterai & Daya', 'Kapasitas & Ketahanan', '72.4Wh (Hingga 22 Jam Video Playback)', true],
                ],
            ],
            [
                'slug' => 'asus-rog-zephyrus-g16-oled',
                'name' => 'ASUS ROG Zephyrus G16 OLED RTX 4070',
                'category' => 'laptop-ultrabook',
                'brand' => 'asus-rog',
                'sku_prefix' => 'ROG-ZG16',
                'image' => '/images/products/laptop.svg',
                'warranty_months' => 24,
                'warranty_type' => 'ASUS Perfect Warranty 2 Tahun Resmi',
                'weight_grams' => 1850,
                'is_featured' => true,
                'sold_count' => 98,
                'short_description' => 'Laptop gaming tipis CNC aluminium dengan layar ROG Nebula OLED 240Hz dan RTX 4070.',
                'description' => 'ASUS ROG Zephyrus G16 memadukan bodi aluminium CNC super tipis 1.49 cm dengan performa grafis NVIDIA GeForce RTX 4070 8GB GDDR6 dan prosesor Intel Core Ultra 9. Layar ROG Nebula Display OLED 2.5K 240Hz bersertifikasi Pantone Validated menjadikannya sempurna untuk gaming kompetitif maupun grading warna profesional.',
                'variants' => [
                    ['sku' => 'ROG-G16-32-1TB-GRY', 'name' => 'Eclipse Gray • 32GB / 1TB RTX 4070', 'attributes' => ['Warna' => 'Eclipse Gray', 'RAM' => '32GB', 'Storage' => '1TB NVMe'], 'price' => 29499000, 'compare_at_price' => 31999000, 'cost_price' => 25200000, 'stock' => 9, 'is_default' => true],
                    ['sku' => 'ROG-G16-32-2TB-WHT', 'name' => 'Platinum White • 32GB / 2TB RTX 4070', 'attributes' => ['Warna' => 'Platinum White', 'RAM' => '32GB', 'Storage' => '2TB NVMe'], 'price' => 32499000, 'compare_at_price' => 34999000, 'cost_price' => 27800000, 'stock' => 3, 'is_default' => false],
                ],
                'specs' => [
                    ['Performa', 'Prosesor / Chipset', 'Intel Core Ultra 9 185H + RTX 4070 8GB', true],
                    ['Performa', 'Memori RAM', '32GB LPDDR5X 7467MHz', true],
                    ['Layar', 'Panel & Resolusi', '16" ROG Nebula OLED 2.5K (2560 x 1600) 240Hz', true],
                    ['Konektivitas', 'Port I/O', 'Thunderbolt 4, USB-C 3.2 Gen2, HDMI 2.1, Wi-Fi 6E', false],
                    ['Baterai & Daya', 'Kapasitas & Ketahanan', '90Wh Fast Charging 50% dalam 30 menit', true],
                ],
            ],
            [
                'slug' => 'iphone-16-pro-titanium',
                'name' => 'iPhone 16 Pro Titanium 5G',
                'category' => 'smartphone-tablet',
                'brand' => 'apple',
                'sku_prefix' => 'APL-IP16P',
                'image' => '/images/products/smartphone.svg',
                'warranty_months' => 12,
                'warranty_type' => 'Garansi Resmi Apple Indonesia (TAM/iBox)',
                'weight_grams' => 380,
                'is_featured' => true,
                'sold_count' => 310,
                'short_description' => 'Desain Titanium Grade 5, chip A18 Pro, Camera Control, dan perekaman Dolby Vision 4K 120fps.',
                'description' => 'iPhone 16 Pro hadir dengan bodi Titanium Grade 5 yang ringan dan kokoh, chip A18 Pro 3nm untuk komputasi AI dan gaming kelas konsol, serta sistem kamera Pro 48MP dengan telefoto periskop 5x optical zoom.',
                'variants' => [
                    ['sku' => 'IP16P-256-DESERT', 'name' => 'Desert Titanium • 256GB', 'attributes' => ['Warna' => 'Desert Titanium', 'Storage' => '256GB'], 'price' => 20999000, 'compare_at_price' => 22499000, 'cost_price' => 18500000, 'stock' => 25, 'is_default' => true],
                    ['sku' => 'IP16P-512-BLACK', 'name' => 'Black Titanium • 512GB', 'attributes' => ['Warna' => 'Black Titanium', 'Storage' => '512GB'], 'price' => 24999000, 'compare_at_price' => 26499000, 'cost_price' => 21900000, 'stock' => 11, 'is_default' => false],
                ],
                'specs' => [
                    ['Performa', 'Prosesor / Chipset', 'Apple A18 Pro (6-Core GPU, 16-Core Neural Engine)', true],
                    ['Layar', 'Panel & Resolusi', '6.3" Super Retina XDR OLED ProMotion 120Hz', true],
                    ['Kamera', 'Kamera Utama', '48MP Fusion + 48MP Ultra Wide + 12MP 5x Telephoto', true],
                    ['Konektivitas', 'Port & Jaringan', 'USB-C USB 3 (10Gb/s), 5G, Wi-Fi 7, NFC', false],
                    ['Baterai & Daya', 'Ketahanan', 'MagSafe 25W + USB-C Fast Charge, IP68', true],
                ],
            ],
            [
                'slug' => 'samsung-galaxy-s25-ultra',
                'name' => 'Samsung Galaxy S25 Ultra 5G (S Pen)',
                'category' => 'smartphone-tablet',
                'brand' => 'samsung',
                'sku_prefix' => 'SAM-S25U',
                'image' => '/images/products/smartphone.svg',
                'warranty_months' => 12,
                'warranty_type' => 'Garansi Resmi SEIN Indonesia 1 Tahun',
                'weight_grams' => 410,
                'is_featured' => true,
                'sold_count' => 215,
                'short_description' => 'Snapdragon 8 Elite for Galaxy, kamera 200MP Quad Telephoto, layar anti-reflektif Gorilla Armor 2.',
                'description' => 'Galaxy S25 Ultra membawa pengalaman produktivitas mobile tertinggi dengan S Pen terintegrasi, Galaxy AI real-time translation, layar Dynamic AMOLED 2X QHD+ 120Hz anti-silau, dan kamera 200MP yang tajam bahkan di kondisi minim cahaya.',
                'variants' => [
                    ['sku' => 'S25U-12-256-TBLU', 'name' => 'Titanium Silverblue • 12GB / 256GB', 'attributes' => ['Warna' => 'Titanium Silverblue', 'Storage' => '256GB'], 'price' => 19999000, 'compare_at_price' => 21999000, 'cost_price' => 17200000, 'stock' => 18, 'is_default' => true],
                    ['sku' => 'S25U-12-512-TBLK', 'name' => 'Titanium Black • 12GB / 512GB', 'attributes' => ['Warna' => 'Titanium Black', 'Storage' => '512GB'], 'price' => 22499000, 'compare_at_price' => 24499000, 'cost_price' => 19400000, 'stock' => 4, 'is_default' => false],
                ],
                'specs' => [
                    ['Performa', 'Prosesor / Chipset', 'Snapdragon 8 Elite for Galaxy (3nm)', true],
                    ['Layar', 'Panel & Resolusi', '6.9" Dynamic AMOLED 2X QHD+ 120Hz (2600 nits)', true],
                    ['Kamera', 'Kamera Utama', '200MP Wide + 50MP Ultra Wide + 50MP 5x + 10MP 3x', true],
                    ['Konektivitas', 'Port & Jaringan', 'USB-C 3.2, 5G, Wi-Fi 7, Ultra Wideband (UWB)', false],
                    ['Baterai & Daya', 'Kapasitas & Ketahanan', '5000mAh • 45W Super Fast Charging 2.0', true],
                ],
            ],
            [
                'slug' => 'sony-wh-1000xm5-anc',
                'name' => 'Sony WH-1000XM5 Wireless ANC Headphones',
                'category' => 'audio-hifi',
                'brand' => 'sony',
                'sku_prefix' => 'SNY-XM5',
                'image' => '/images/products/headphones.svg',
                'warranty_months' => 12,
                'warranty_type' => 'Garansi Resmi Sony Indonesia 1 Tahun',
                'weight_grams' => 650,
                'is_featured' => true,
                'sold_count' => 420,
                'short_description' => 'Peredam bising aktif terbaik di kelasnya dengan 8 mikrofon, dukungan LDAC Hi-Res Audio, baterai 30 jam.',
                'description' => 'Sony WH-1000XM5 mengandalkan dual-processor V1 dan QN1 untuk meredam kebisingan frekuensi tinggi hingga rendah secara adaptif. Driver 30mm komposit serat karbon menghasilkan suara vokal jernih dan bass presisi, lengkap dengan multipoint Bluetooth 5.2.',
                'variants' => [
                    ['sku' => 'SNY-XM5-BLK', 'name' => 'Midnight Black', 'attributes' => ['Warna' => 'Midnight Black'], 'price' => 4599000, 'compare_at_price' => 5999000, 'cost_price' => 3650000, 'stock' => 34, 'is_default' => true],
                    ['sku' => 'SNY-XM5-SLV', 'name' => 'Platinum Silver', 'attributes' => ['Warna' => 'Platinum Silver'], 'price' => 4699000, 'compare_at_price' => 5999000, 'cost_price' => 3700000, 'stock' => 19, 'is_default' => false],
                ],
                'specs' => [
                    ['Audio', 'Driver & Codec', '30mm Carbon Fiber Dome • SBC, AAC, LDAC', true],
                    ['Audio', 'Active Noise Cancelling', 'Dual Processor (QN1 + V1) + 8 Mikrofon', true],
                    ['Konektivitas', 'Wireless & Kabel', 'Bluetooth 5.2 Multipoint + 3.5mm Audio Jack', false],
                    ['Baterai & Daya', 'Ketahanan Baterai', '30 Jam (ANC ON) / 40 Jam (ANC OFF), USB-C PD', true],
                ],
            ],
            [
                'slug' => 'lg-ultragear-27-oled-240hz',
                'name' => 'LG UltraGear 27GS95QE 27" OLED 240Hz',
                'category' => 'monitor-display',
                'brand' => 'lg',
                'sku_prefix' => 'LG-27OLED',
                'image' => '/images/products/monitor.svg',
                'warranty_months' => 36,
                'warranty_type' => 'Garansi Resmi LG Indonesia 3 Tahun (Panel & Service)',
                'weight_grams' => 7400,
                'is_featured' => true,
                'sold_count' => 64,
                'short_description' => 'Monitor OLED QHD 240Hz dengan waktu respon 0.03ms GtG, kontras 1.5M:1, dan DisplayHDR True Black 400.',
                'description' => 'Dirancang untuk atlet esports dan kreator konten, LG UltraGear 27GS95QE menampilkan panel Micro Lens Array+ OLED yang super terang dengan warna hitam sempurna dan waktu respon instan 0.03ms tanpa ghosting.',
                'variants' => [
                    ['sku' => 'LG-27GS95QE-B', 'name' => '27" QHD OLED 240Hz Matte', 'attributes' => ['Ukuran' => '27 Inci', 'Panel' => 'WOLED MLA+'], 'price' => 11899000, 'compare_at_price' => 13999000, 'cost_price' => 9800000, 'stock' => 8, 'is_default' => true],
                ],
                'specs' => [
                    ['Layar', 'Panel & Resolusi', '26.5" QHD (2560 x 1440) WOLED 240Hz', true],
                    ['Layar', 'Waktu Respon & HDR', '0.03ms GtG • DisplayHDR True Black 400', true],
                    ['Konektivitas', 'Port Video', '2x HDMI 2.1, 1x DisplayPort 1.4, USB 3.0 Hub', false],
                    ['Ergonomi', 'Stand Adjustment', 'Tilt, Height, Swivel, Pivot (VESA 100x100)', false],
                ],
            ],
            [
                'slug' => 'asus-rog-strix-rtx-4070-ti-super',
                'name' => 'ASUS ROG Strix GeForce RTX 4070 Ti SUPER 16GB',
                'category' => 'komponen-pc-gpu',
                'brand' => 'asus-rog',
                'sku_prefix' => 'ROG-4070TIS',
                'image' => '/images/products/gpu.svg',
                'warranty_months' => 36,
                'warranty_type' => 'Garansi Resmi Distributor Indonesia 3 Tahun',
                'weight_grams' => 2300,
                'is_featured' => false,
                'sold_count' => 45,
                'short_description' => '16GB GDDR6X 256-bit, arsitektur Ada Lovelace, DLSS 3.5 Ray Reconstruction, pendingin Axial-tech 3 fan.',
                'description' => 'Kartu grafis enthusiast untuk gaming 4K dan akselerasi rendering 3D / AI lokal. Hadir dengan heatsink masif 3.15-slot, vapor chamber, dual BIOS (Performance/Quiet), dan komponen Power Delivery kelas server.',
                'variants' => [
                    ['sku' => 'ROG-STRIX-4070TIS-O16G', 'name' => 'OC Edition 16GB GDDR6X', 'attributes' => ['VRAM' => '16GB GDDR6X', 'Edisi' => 'OC Edition'], 'price' => 15750000, 'compare_at_price' => 16999000, 'cost_price' => 13800000, 'stock' => 6, 'is_default' => true],
                ],
                'specs' => [
                    ['Performa', 'GPU & CUDA Cores', 'NVIDIA RTX 4070 Ti SUPER • 8448 CUDA Cores', true],
                    ['Performa', 'VRAM & Bus', '16GB GDDR6X • 256-bit Interface', true],
                    ['Konektivitas', 'Display Output', '2x HDMI 2.1a, 3x DisplayPort 1.4a', false],
                    ['Baterai & Daya', 'Rekomendasi PSU', '750W (16-pin 12VHPWR Connector)', true],
                ],
            ],
            [
                'slug' => 'keychron-q1-pro-qmk-wireless',
                'name' => 'Keychron Q1 Pro QMK/VIA Wireless Mechanical Keyboard',
                'category' => 'periferal-gaming',
                'brand' => 'keychron',
                'sku_prefix' => 'KEY-Q1PRO',
                'image' => '/images/products/keyboard.svg',
                'warranty_months' => 12,
                'warranty_type' => 'Garansi Resmi Distributor Indonesia 1 Tahun',
                'weight_grams' => 1950,
                'is_featured' => true,
                'sold_count' => 287,
                'short_description' => 'Full CNC Aluminium 75%, Double-Gasket Mount, Hot-Swappable, Bluetooth 5.1 + Kabel, dukungan QMK/VIA.',
                'description' => 'Keyboard mechanical enthusiast berbahan CNC aluminium solid 6063 dengan konstruksi double-gasket yang menghasilkan sensasi ketik lembut dan suara thocky. Mendukung remap tombol instan via VIA tanpa software berat.',
                'variants' => [
                    ['sku' => 'KEY-Q1P-BLK-BANANA', 'name' => 'Carbon Black • K Pro Banana (Tactile)', 'attributes' => ['Warna' => 'Carbon Black', 'Switch' => 'K Pro Banana'], 'price' => 2799000, 'compare_at_price' => 3199000, 'cost_price' => 2100000, 'stock' => 22, 'is_default' => true],
                    ['sku' => 'KEY-Q1P-WHT-RED', 'name' => 'Shell White • K Pro Red (Linear)', 'attributes' => ['Warna' => 'Shell White', 'Switch' => 'K Pro Red'], 'price' => 2799000, 'compare_at_price' => 3199000, 'cost_price' => 2100000, 'stock' => 15, 'is_default' => false],
                ],
                'specs' => [
                    ['Konstruksi', 'Material & Layout', '6063 CNC Aluminium • 75% Gasket Mount + Knob', true],
                    ['Kustomisasi', 'Socket & Firmware', '5-pin Hot-Swappable • QMK/VIA Open Source', true],
                    ['Konektivitas', 'Mode Koneksi', 'Bluetooth 5.1 (3 Perangkat) + USB-C Wired', false],
                    ['Baterai & Daya', 'Kapasitas', '4000mAh Li-Po (Hingga 300 Jam Non-Backlight)', true],
                ],
            ],
            [
                'slug' => 'logitech-g-pro-x-superlight-2',
                'name' => 'Logitech G PRO X SUPERLIGHT 2 LIGHTSPEED',
                'category' => 'periferal-gaming',
                'brand' => 'logitech',
                'sku_prefix' => 'LOG-GPXS2',
                'image' => '/images/products/mouse.svg',
                'warranty_months' => 24,
                'warranty_type' => 'Garansi Resmi Logitech G Indonesia 2 Tahun',
                'weight_grams' => 320,
                'is_featured' => false,
                'sold_count' => 380,
                'short_description' => 'Mouse esports ultra-ringan 60g, sensor HERO 2 44.000 DPI, polling rate hingga 8000Hz wireless.',
                'description' => 'Standar emas mouse esports profesional yang kini diperbarui dengan switch optikal-mekanikal LIGHTFORCE, pengisian daya USB-C, baterai hingga 95 jam, dan sensor HERO 2 dengan akurasi sub-mikron.',
                'variants' => [
                    ['sku' => 'LOG-GPXS2-BLK', 'name' => 'Black (60g)', 'attributes' => ['Warna' => 'Black'], 'price' => 2149000, 'compare_at_price' => 2499000, 'cost_price' => 1680000, 'stock' => 40, 'is_default' => true],
                    ['sku' => 'LOG-GPXS2-MGT', 'name' => 'Magenta (60g)', 'attributes' => ['Warna' => 'Magenta'], 'price' => 2199000, 'compare_at_price' => 2499000, 'cost_price' => 1700000, 'stock' => 12, 'is_default' => false],
                ],
                'specs' => [
                    ['Sensor', 'Tracking Sensor', 'HERO 2 (100 - 44.000 DPI, >888 IPS)', true],
                    ['Performa', 'Polling Rate & Switch', '8000Hz LIGHTSPEED • LIGHTFORCE Hybrid', true],
                    ['Fisik', 'Bobot', '60 gram (Zero-additive PTFE feet)', true],
                    ['Baterai & Daya', 'Ketahanan', 'Hingga 95 Jam • USB-C Charging', false],
                ],
            ],
            [
                'slug' => 'anker-prime-27650mah-250w-gan',
                'name' => 'Anker Prime 27.650mAh Power Bank 250W GaN',
                'category' => 'smart-power-iot',
                'brand' => 'anker',
                'sku_prefix' => 'ANK-PR250',
                'image' => '/images/products/powerbank.svg',
                'warranty_months' => 18,
                'warranty_type' => 'Garansi Resmi Anker Indonesia 18 Bulan Tukar Baru',
                'weight_grams' => 720,
                'is_featured' => true,
                'sold_count' => 195,
                'short_description' => 'Output total 250W (PD 3.1 140W per port), layar LCD cerdas + kontrol aplikasi Bluetooth, aman dibawa ke kabin pesawat.',
                'description' => 'Power bank bertenaga tinggi 99.54Wh (lolos standar penerbangan kabin) yang sanggup mengisi daya MacBook Pro 16" hingga 50% hanya dalam 28 menit. Dilengkapi layar pintar real-time watt meter dan ActiveShield 2.0.',
                'variants' => [
                    ['sku' => 'ANK-A1340-250W', 'name' => 'Space Gray • 27.650mAh / 250W', 'attributes' => ['Kapasitas' => '27.650mAh', 'Output' => '250W Max'], 'price' => 2299000, 'compare_at_price' => 2699000, 'cost_price' => 1750000, 'stock' => 28, 'is_default' => true],
                ],
                'specs' => [
                    ['Baterai & Daya', 'Kapasitas Energi', '27.650mAh (99.54Wh — Flight Approved)', true],
                    ['Baterai & Daya', 'Output Maksimal', '250W Total (2x USB-C PD 3.1 140W + 1x USB-A)', true],
                    ['Fitur Cerdas', 'Monitoring', 'Smart Digital Display + Anker App Bluetooth', false],
                    ['Keamanan', 'Proteksi', 'ActiveShield 2.0 Thermal Guard', false],
                ],
            ],
        ];

        $seededVariants = [];

        foreach ($productsCatalog as $item) {
            $product = Product::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $categories[$item['category']]->id,
                    'brand_id' => $brands[$item['brand']]->id,
                    'name' => $item['name'],
                    'sku_prefix' => $item['sku_prefix'],
                    'short_description' => $item['short_description'],
                    'description' => $item['description'],
                    'warranty_months' => $item['warranty_months'],
                    'warranty_type' => $item['warranty_type'],
                    'condition' => 'new',
                    'weight_grams' => $item['weight_grams'],
                    'length_cm' => 35,
                    'width_cm' => 24,
                    'height_cm' => 8,
                    'is_featured' => $item['is_featured'],
                    'is_active' => true,
                    'rating_avg' => 4.9,
                    'review_count' => 1,
                    'sold_count' => $item['sold_count'],
                    'meta_title' => $item['name'].' | Voltara Electronics',
                    'meta_description' => $item['short_description'],
                ],
            );

            ProductImage::firstOrCreate(
                ['product_id' => $product->id, 'is_primary' => true],
                [
                    'url' => $item['image'],
                    'alt_text' => $item['name'],
                    'sort_order' => 1,
                ],
            );

            foreach ($item['variants'] as $vData) {
                $variant = ProductVariant::updateOrCreate(
                    ['sku' => $vData['sku']],
                    [
                        'product_id' => $product->id,
                        'name' => $vData['name'],
                        'attributes' => $vData['attributes'],
                        'price' => $vData['price'],
                        'compare_at_price' => $vData['compare_at_price'],
                        'cost_price' => $vData['cost_price'],
                        'stock' => $vData['stock'],
                        'reserved_stock' => 0,
                        'low_stock_threshold' => 5,
                        'weight_grams' => $item['weight_grams'],
                        'is_default' => $vData['is_default'],
                        'is_active' => true,
                    ],
                );
                $seededVariants[$vData['sku']] = $variant;

                if ($variant->stockMovements()->count() === 0) {
                    StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'user_id' => $admin->id,
                        'type' => 'in',
                        'quantity' => $vData['stock'],
                        'stock_before' => 0,
                        'stock_after' => $vData['stock'],
                        'reference_type' => 'initial_seed',
                        'notes' => 'Stok awal gudang pusat Voltara',
                    ]);
                }
            }

            if ($product->specifications()->count() === 0) {
                foreach ($item['specs'] as $idx => [$group, $key, $val, $highlight]) {
                    ProductSpecification::create([
                        'product_id' => $product->id,
                        'spec_group' => $group,
                        'spec_key' => $key,
                        'spec_value' => $val,
                        'is_highlight' => $highlight,
                        'is_comparable' => true,
                        'sort_order' => $idx + 1,
                    ]);
                }
            }

            if ($product->reviews()->count() === 0) {
                ProductReview::create([
                    'product_id' => $product->id,
                    'user_id' => $customer->id,
                    'rating' => 5,
                    'title' => 'Original, segel resmi, pengiriman kilat!',
                    'comment' => 'Unit diterima dalam kondisi segel resmi, serial number langsung terverifikasi di web distributor, dan packing kayu/bubble sangat aman.',
                    'pros' => ['Garansi resmi terverifikasi', 'Performa sangat kencang', 'Pengemasan aman'],
                    'cons' => [],
                    'is_verified_purchase' => true,
                    'is_approved' => true,
                    'helpful_count' => 8,
                ]);
            }

            if ($product->questions()->count() === 0) {
                ProductQuestion::create([
                    'product_id' => $product->id,
                    'user_id' => $customer->id,
                    'question' => 'Apakah produk ini mendapatkan garansi resmi Indonesia dan faktur pembelian untuk klaim service center?',
                    'answer' => 'Betul Kak, semua unit di Voltara Electronics 100% garansi resmi Indonesia dan invoice resmi beserta nomor seri tercatat otomatis di halaman Riwayat Pesanan Anda.',
                    'answered_by' => $admin->id,
                    'answered_at' => now()->subDays(2),
                    'is_published' => true,
                ]);
            }
        }

        // Flash Sale
        $flashSale = FlashSale::updateOrCreate(
            ['slug' => 'voltara-tech-flash-deal'],
            [
                'title' => 'Voltara Tech Flash Deal',
                'banner_text' => 'Diskon kilat perangkat audio, gaming & power flagship bergaransi resmi!',
                'starts_at' => now()->subHours(2),
                'ends_at' => now()->addHours(18),
                'is_active' => true,
            ],
        );

        $flashTargets = [
            'SNY-XM5-BLK' => ['flash_price' => 4199000, 'quota' => 15, 'sold_count' => 6],
            'KEY-Q1P-BLK-BANANA' => ['flash_price' => 2499000, 'quota' => 12, 'sold_count' => 5],
            'LOG-GPXS2-BLK' => ['flash_price' => 1899000, 'quota' => 20, 'sold_count' => 9],
            'ANK-A1340-250W' => ['flash_price' => 1999000, 'quota' => 15, 'sold_count' => 4],
        ];

        foreach ($flashTargets as $sku => $fData) {
            if (isset($seededVariants[$sku])) {
                FlashSaleItem::updateOrCreate(
                    [
                        'flash_sale_id' => $flashSale->id,
                        'product_variant_id' => $seededVariants[$sku]->id,
                    ],
                    $fData,
                );
            }
        }

        // Vouchers
        Voucher::updateOrCreate(
            ['code' => 'VOLTARA10'],
            [
                'name' => 'Diskon Elektronik 10%',
                'description' => 'Potongan 10% hingga Rp 750.000 untuk transaksi minimal Rp 1.500.000.',
                'discount_type' => DiscountType::Percentage,
                'discount_value' => 10,
                'max_discount_amount' => 750000,
                'min_purchase_amount' => 1500000,
                'usage_limit' => 500,
                'per_user_limit' => 3,
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->addDays(60),
                'is_active' => true,
            ],
        );

        Voucher::updateOrCreate(
            ['code' => 'GAMING500K'],
            [
                'name' => 'Potongan Langsung Rp 500.000',
                'description' => 'Hemat langsung Rp 500.000 untuk belanja minimal Rp 10.000.000.',
                'discount_type' => DiscountType::Fixed,
                'discount_value' => 500000,
                'min_purchase_amount' => 10000000,
                'usage_limit' => 200,
                'per_user_limit' => 2,
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->addDays(45),
                'is_active' => true,
            ],
        );

        Voucher::updateOrCreate(
            ['code' => 'ONGKIRFREE'],
            [
                'name' => 'Subsidi Ongkir Rp 50.000',
                'description' => 'Gratis biaya pengiriman hingga Rp 50.000 untuk semua kategori.',
                'discount_type' => DiscountType::FreeShipping,
                'discount_value' => 50000,
                'min_purchase_amount' => 500000,
                'usage_limit' => 1000,
                'per_user_limit' => 5,
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->addDays(90),
                'is_active' => true,
            ],
        );

        // Product Bundles
        $bundle1 = ProductBundle::updateOrCreate(
            ['slug' => 'paket-esports-desk-pro'],
            [
                'name' => 'Paket Esports Desk Pro (Keyboard + Mouse)',
                'description' => 'Kombinasi Keychron Q1 Pro CNC Aluminium + Logitech G PRO X Superlight 2 dengan harga hemat.',
                'bundle_price' => 4550000,
                'is_active' => true,
            ],
        );

        if ($bundle1->items()->count() === 0 && isset($seededVariants['KEY-Q1P-BLK-BANANA'], $seededVariants['LOG-GPXS2-BLK'])) {
            ProductBundleItem::create([
                'product_bundle_id' => $bundle1->id,
                'product_variant_id' => $seededVariants['KEY-Q1P-BLK-BANANA']->id,
                'quantity' => 1,
            ]);
            ProductBundleItem::create([
                'product_bundle_id' => $bundle1->id,
                'product_variant_id' => $seededVariants['LOG-GPXS2-BLK']->id,
                'quantity' => 1,
            ]);
        }

        // Wishlist for Budi
        $mbp = Product::where('slug', 'macbook-pro-14-m4-pro')->first();
        if ($mbp) {
            Wishlist::firstOrCreate([
                'user_id' => $customer->id,
                'product_id' => $mbp->id,
            ]);
        }

        // Completed Demo Order with Serial Number & RMA Sample
        if (Order::where('order_number', 'INV/20261201/VLT/0001')->doesntExist() && isset($seededVariants['SNY-XM5-BLK'])) {
            $xm5 = $seededVariants['SNY-XM5-BLK'];
            $order = Order::create([
                'order_number' => 'INV/20261201/VLT/0001',
                'user_id' => $customer->id,
                'status' => OrderStatus::Completed,
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => PaymentMethod::VirtualAccountBca,
                'shipping_courier' => 'JNE',
                'shipping_service' => 'JNE YES (Yakin Esok Sampai)',
                'shipping_etd' => '1 Hari',
                'shipping_insurance' => true,
                'insurance_fee' => 23000,
                'tracking_number' => 'JNE-019283746511',
                'subtotal' => 4599000,
                'discount_amount' => 0,
                'shipping_cost' => 28000,
                'payment_fee' => 4000,
                'total_amount' => 4654000,
                'shipping_address' => [
                    'recipient_name' => $addressHome->recipient_name,
                    'phone' => $addressHome->phone,
                    'province' => $addressHome->province,
                    'city' => $addressHome->city,
                    'district' => $addressHome->district,
                    'postal_code' => $addressHome->postal_code,
                    'street_address' => $addressHome->street_address,
                ],
                'paid_at' => now()->subDays(4),
                'shipped_at' => now()->subDays(3),
                'completed_at' => now()->subDays(1),
            ]);

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $xm5->product_id,
                'product_variant_id' => $xm5->id,
                'product_name' => $xm5->product->name,
                'variant_name' => $xm5->name,
                'sku' => $xm5->sku,
                'unit_price' => 4599000,
                'cost_price' => $xm5->cost_price,
                'quantity' => 1,
                'subtotal' => 4599000,
                'warranty_months' => 12,
                'warranty_expires_at' => now()->addMonths(12),
                'serial_numbers' => ['SNY-XM5-ID-99482100'],
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $customer->id,
                'status' => OrderStatus::PendingPayment,
                'title' => 'Pesanan Dibuat',
                'description' => 'Menunggu pembayaran via BCA Virtual Account.',
                'created_at' => now()->subDays(4)->subHours(1),
            ]);
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $admin->id,
                'status' => OrderStatus::Paid,
                'title' => 'Pembayaran Terverifikasi',
                'description' => 'Dana diterima melalui BCA Virtual Account.',
                'created_at' => now()->subDays(4),
            ]);
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $admin->id,
                'status' => OrderStatus::Shipped,
                'title' => 'Dikirim via JNE YES',
                'description' => 'Nomor Resi: JNE-019283746511 • SN dicatat oleh tim QC.',
                'created_at' => now()->subDays(3),
            ]);
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $customer->id,
                'status' => OrderStatus::Completed,
                'title' => 'Pesanan Selesai',
                'description' => 'Pesanan dikonfirmasi diterima oleh pembeli.',
                'created_at' => now()->subDays(1),
            ]);

            PaymentTransaction::create([
                'order_id' => $order->id,
                'transaction_ref' => 'TRX-VLT-DEMO-0001',
                'payment_method' => PaymentMethod::VirtualAccountBca,
                'status' => PaymentStatus::Paid,
                'amount' => 4654000,
                'va_number' => '8801081234567890',
                'paid_at' => now()->subDays(4),
            ]);

            RmaRequest::create([
                'rma_number' => 'RMA-20261202-001',
                'order_id' => $order->id,
                'order_item_id' => $orderItem->id,
                'user_id' => $customer->id,
                'serial_number' => 'SNY-XM5-ID-99482100',
                'issue_category' => 'Konektivitas Bluetooth',
                'description' => 'Contoh tiket RMA: pengecekan firmware multipoint Bluetooth oleh teknisi.',
                'resolution_type' => 'repair',
                'status' => RmaStatus::Reviewing,
                'admin_notes' => 'Tiket diterima oleh tim QA. Jadwal diagnosa selesai dalam 1x24 jam.',
            ]);
        }
    }
}
