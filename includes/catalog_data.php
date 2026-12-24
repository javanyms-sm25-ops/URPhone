<?php
function buildProductKey($brand, $title)
{
    return strtolower(trim((string) $brand) . '|' . trim((string) $title));
}

function getDemoProductDetails()
{
    return [
        buildProductKey('Apple', 'iPhone 17 Pro Max') => [
            'color' => 'Deep Blue',
            'storage' => '2TB',
            'ram' => '12GB',
            'display_size' => '6.9-inch Super Retina XDR OLED',
            'processor' => 'A19 Pro',
            'rear_camera' => '48MP + 12MP + 12MP',
            'front_camera' => '12MP',
            'battery' => '4,900mAh',
            'operating_system' => 'iOS',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('Apple', 'iPhone 17 Pro') => [
            'color' => 'Cosmic Orange',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.3-inch Super Retina XDR OLED',
            'processor' => 'A19 Pro',
            'rear_camera' => '48MP + 12MP + 12MP',
            'front_camera' => '12MP',
            'battery' => '4,300mAh',
            'operating_system' => 'iOS',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('Apple', 'iPhone 17') => [
            'color' => 'Mist Blue',
            'storage' => '512GB',
            'ram' => '8GB',
            'display_size' => '6.1-inch OLED',
            'processor' => 'A19',
            'rear_camera' => '48MP + 12MP',
            'front_camera' => '12MP',
            'battery' => '3,900mAh',
            'operating_system' => 'iOS',
            'connectivity' => '5G, Wi-Fi 6E, Bluetooth 5.3',
        ],
        buildProductKey('Apple', 'iPhone 17e') => [
            'color' => 'Soft Pink',
            'storage' => '512GB',
            'ram' => '8GB',
            'display_size' => '6.1-inch OLED',
            'processor' => 'A18',
            'rear_camera' => '48MP',
            'front_camera' => '12MP',
            'battery' => '3,500mAh',
            'operating_system' => 'iOS',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.3',
        ],
        buildProductKey('Apple', 'iPhone Air') => [
            'color' => 'Silver',
            'storage' => '256GB',
            'ram' => '8GB',
            'display_size' => '6.6-inch OLED',
            'processor' => 'A19',
            'rear_camera' => '48MP + 12MP',
            'front_camera' => '12MP',
            'battery' => '4,200mAh',
            'operating_system' => 'iOS',
            'connectivity' => '5G, Wi-Fi 6E, Bluetooth 5.3',
        ],
        buildProductKey('Apple', 'iPhone 15') => [
            'color' => 'Pink',
            'storage' => '128GB',
            'ram' => '6GB',
            'display_size' => '6.1-inch Super Retina XDR',
            'processor' => 'A16 Bionic',
            'rear_camera' => '48MP + 12MP',
            'front_camera' => '12MP',
            'battery' => '3,349mAh',
            'operating_system' => 'iOS',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.3',
        ],
        buildProductKey('Samsung', 'Galaxy S24 Ultra') => [
            'color' => 'Titanium Gray',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.8-inch Dynamic AMOLED 2X',
            'processor' => 'Snapdragon 8 Gen 3',
            'rear_camera' => '200MP + 50MP + 12MP + 10MP',
            'front_camera' => '12MP',
            'battery' => '5,000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.3',
        ],
        buildProductKey('Samsung', 'Galaxy Z Fold5 5G') => [
            'color' => 'Phantom Black',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '7.6-inch foldable AMOLED',
            'processor' => 'Snapdragon 8 Gen 2',
            'rear_camera' => '50MP + 12MP + 10MP',
            'front_camera' => '10MP',
            'battery' => '4,400mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6E, Bluetooth 5.3',
        ],
        buildProductKey('Samsung', 'Galaxy A55') => [
            'color' => 'Awesome Iceblue',
            'storage' => '256GB',
            'ram' => '8GB',
            'display_size' => '6.6-inch Super AMOLED',
            'processor' => 'Exynos 1480',
            'rear_camera' => '50MP + 12MP + 5MP',
            'front_camera' => '32MP',
            'battery' => '5,000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.3',
        ],
        buildProductKey('Samsung', 'Galaxy S26 Ultra') => [
            'color' => 'Pink Gold',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.9-inch Dynamic AMOLED 2X',
            'processor' => 'Snapdragon 8 Elite Gen 5',
            'rear_camera' => '10MP + 50MP + 50MP',
            'front_camera' => '200MP',
            'battery' => '5,000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 6.0',
        ],
        buildProductKey('vivo', 'V70') => [
            'color' => 'Golden Hour',
            'storage' => '256GB',
            'ram' => '12GB',
            'display_size' => '6.78-inch AMOLED',
            'processor' => 'Dimensity 8300',
            'rear_camera' => '50MP + 8MP + 2MP',
            'front_camera' => '50MP',
            'battery' => '5,000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.3',
        ],
        buildProductKey('vivo', 'V70 FE') => [
            'color' => 'Muse Purple',
            'storage' => '256GB',
            'ram' => '8GB',
            'display_size' => '6.67-inch AMOLED',
            'processor' => 'Snapdragon 7 Gen 3',
            'rear_camera' => '50MP + 8MP',
            'front_camera' => '32MP',
            'battery' => '5,000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.2',
        ],
        buildProductKey('vivo', 'Y21 5G') => [
            'color' => 'Gold',
            'storage' => '128GB',
            'ram' => '4GB',
            'display_size' => '6.51-inch LCD',
            'processor' => 'Dimensity 6300',
            'rear_camera' => '13MP + 2MP',
            'front_camera' => '8MP',
            'battery' => '6,500mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 5, Bluetooth 5.1',
        ],
        buildProductKey('vivo', 'V70 5G') => [
            'color' => 'Gold',
            'storage' => '256GB',
            'ram' => '8GB',
            'display_size' => '6.78-inch AMOLED',
            'processor' => 'Dimensity 8300',
            'rear_camera' => '50MP + 8MP + 2MP',
            'front_camera' => '50MP',
            'battery' => '5,100mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.3',
        ],
        buildProductKey('Google', 'Pixel 10') => [
            'color' => 'Indigo',
            'storage' => '256GB',
            'ram' => '12GB',
            'display_size' => '6.3-inch OLED',
            'processor' => 'Google Tensor G5',
            'rear_camera' => '50MP + 12MP',
            'front_camera' => '12MP',
            'battery' => '4,700mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('Google', 'Pixel 10 Pro') => [
            'color' => 'Obsidian',
            'storage' => '256GB',
            'ram' => '16GB',
            'display_size' => '6.7-inch LTPO OLED',
            'processor' => 'Google Tensor G5',
            'rear_camera' => '50MP + 48MP + 48MP',
            'front_camera' => '12MP',
            'battery' => '5,050mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('HONOR', 'X9d 5G') => [
            'color' => 'Reddish Brown',
            'storage' => '256GB',
            'ram' => '12GB',
            'display_size' => '6.78-inch AMOLED',
            'processor' => 'Snapdragon 6 Gen 1',
            'rear_camera' => '108MP + 5MP + 2MP',
            'front_camera' => '16MP',
            'battery' => '5,800mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 5, Bluetooth 5.1',
        ],
        buildProductKey('OPPO', 'Find X9 Pro') => [
            'color' => 'Silk White',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.78-inch AMOLED',
            'processor' => 'Dimensity 9500',
            'rear_camera' => '50MP + 50MP + 50MP',
            'front_camera' => '200MP',
            'battery' => '7,500mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 6.0',
        ],
        buildProductKey('Huawei', 'Pura 70') => [
            'color' => 'Pink',
            'storage' => '256GB',
            'ram' => '12GB',
            'display_size' => '6.6-inch OLED',
            'processor' => 'Kirin 9010',
            'rear_camera' => '50MP + 13MP + 12MP',
            'front_camera' => '13MP',
            'battery' => '4,900mAh',
            'operating_system' => 'EMUI',
            'connectivity' => '4G, Wi-Fi 6, Bluetooth 5.2',
        ],
        buildProductKey('Xiaomi', '14 Ultra') => [
            'color' => 'Black',
            'storage' => '512GB',
            'ram' => '16GB',
            'display_size' => '6.36-inch AMOLED',
            'processor' => 'Snapdragon 8 Gen 3',
            'rear_camera' => '50MP + 50MP + 50MP',
            'front_camera' => '32MP',
            'battery' => '4,610mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('HONOR', 'HONOR 400 Pro') => [
            'color' => 'Lunar Grey',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.78-inch AMOLED',
            'processor' => 'Snapdragon 8 Gen 3',
            'rear_camera' => '200MP + 12MP + 50MP',
            'front_camera' => '50MP',
            'battery' => '5300mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('HONOR', 'HONOR Magic 8 Pro') => [
            'color' => 'Sunrise Gold',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.80-inch LTPO OLED',
            'processor' => 'Snapdragon 8 Elite',
            'rear_camera' => '50MP + 50MP + 200MP',
            'front_camera' => '50MP',
            'battery' => '5600mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('HONOR', 'HONOR 600 Lite') => [
            'color' => 'Desert Gold',
            'storage' => '256GB',
            'ram' => '12GB',
            'display_size' => '6.70-inch AMOLED',
            'processor' => 'Snapdragon 6 Gen 1',
            'rear_camera' => '108MP + 5MP + 2MP',
            'front_camera' => '16MP',
            'battery' => '5000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.2',
        ],
        buildProductKey('Huawei', 'Huawei Mate 80 Pro') => [
            'color' => 'Gold',
            'storage' => '512GB',
            'ram' => '16GB',
            'display_size' => '6.82-inch OLED',
            'processor' => 'Kirin 9020',
            'rear_camera' => '50MP + 48MP + 40MP',
            'front_camera' => '13MP',
            'battery' => '5200mAh',
            'operating_system' => 'EMUI',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('Huawei', 'Huawei Mate XT Ultimate Edition') => [
            'color' => 'Red',
            'storage' => '1TB',
            'ram' => '16GB',
            'display_size' => '10.2-inch foldable OLED',
            'processor' => 'Kirin 9010',
            'rear_camera' => '50MP + 12MP + 12MP',
            'front_camera' => '16MP',
            'battery' => '5600mAh',
            'operating_system' => 'EMUI',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('Huawei', 'Huawei Pura 80 Ultra') => [
            'color' => 'Prestige Gold',
            'storage' => '512GB',
            'ram' => '16GB',
            'display_size' => '6.80-inch OLED',
            'processor' => 'Kirin 9020',
            'rear_camera' => '50MP + 50MP + 50MP',
            'front_camera' => '13MP',
            'battery' => '5100mAh',
            'operating_system' => 'EMUI',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('OPPO', 'OPPO Reno15 Pro 5G') => [
            'color' => 'Aurora Blue',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.78-inch AMOLED',
            'processor' => 'Dimensity 9300',
            'rear_camera' => '50MP + 50MP + 8MP',
            'front_camera' => '50MP',
            'battery' => '5200mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('OPPO', 'OPPO Reno14 Pro 5G') => [
            'color' => 'Opal White',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.74-inch AMOLED',
            'processor' => 'Dimensity 9200',
            'rear_camera' => '50MP + 8MP + 2MP',
            'front_camera' => '32MP',
            'battery' => '5000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6E, Bluetooth 5.3',
        ],
        buildProductKey('OPPO', 'OPPO A6 Pro 5G') => [
            'color' => 'Stellar Blue',
            'storage' => '256GB',
            'ram' => '8GB',
            'display_size' => '6.67-inch LCD',
            'processor' => 'Snapdragon 6 Gen 1',
            'rear_camera' => '64MP + 2MP + 2MP',
            'front_camera' => '16MP',
            'battery' => '5100mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.2',
        ],
        buildProductKey('OPPO', 'OPPO A5 Pro 5G') => [
            'color' => 'Bloom Pink',
            'storage' => '256GB',
            'ram' => '8GB',
            'display_size' => '6.56-inch LCD',
            'processor' => 'Dimensity 700',
            'rear_camera' => '50MP + 2MP',
            'front_camera' => '8MP',
            'battery' => '5800mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 5, Bluetooth 5.1',
        ],
        buildProductKey('Xiaomi', 'Xiaomi 17 Ultra') => [
            'color' => 'Green',
            'storage' => '1TB',
            'ram' => '16GB',
            'display_size' => '6.73-inch AMOLED',
            'processor' => 'Snapdragon 8 Elite',
            'rear_camera' => '50MP + 50MP + 50MP + 50MP',
            'front_camera' => '32MP',
            'battery' => '5300mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('Xiaomi', 'Xiaomi 15T Pro') => [
            'color' => 'Mocha Gold',
            'storage' => '1TB',
            'ram' => '12GB',
            'display_size' => '6.67-inch AMOLED',
            'processor' => 'Dimensity 9300+',
            'rear_camera' => '50MP + 12MP + 8MP',
            'front_camera' => '20MP',
            'battery' => '5000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.3',
        ],
        buildProductKey('REDMI', 'REDMI Note 15 Pro+ 5G') => [
            'color' => 'Blue',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.67-inch AMOLED',
            'processor' => 'Snapdragon 7 Gen 3',
            'rear_camera' => '200MP + 8MP + 2MP',
            'front_camera' => '16MP',
            'battery' => '5100mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.3',
        ],
        buildProductKey('POCO', 'POCO F8 Ultra') => [
            'color' => 'Denim Blue',
            'storage' => '512GB',
            'ram' => '16GB',
            'display_size' => '6.78-inch AMOLED',
            'processor' => 'Snapdragon 8 Elite',
            'rear_camera' => '50MP + 50MP + 32MP',
            'front_camera' => '20MP',
            'battery' => '5300mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 7, Bluetooth 5.4',
        ],
        buildProductKey('POCO', 'POCO M8 5G') => [
            'color' => 'Black',
            'storage' => '128GB',
            'ram' => '6GB',
            'display_size' => '6.74-inch LCD',
            'processor' => 'Dimensity 6100+',
            'rear_camera' => '50MP + 2MP',
            'front_camera' => '8MP',
            'battery' => '5000mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 5, Bluetooth 5.1',
        ],
        buildProductKey('REDMI', 'Redmi Note 14 Pro+ 5G') => [
            'color' => 'Frost Blue',
            'storage' => '512GB',
            'ram' => '12GB',
            'display_size' => '6.67-inch AMOLED',
            'processor' => 'Snapdragon 7s Gen 3',
            'rear_camera' => '200MP + 8MP + 2MP',
            'front_camera' => '20MP',
            'battery' => '5110mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 6, Bluetooth 5.3',
        ],
        buildProductKey('REDMI', 'Redmi Note 13 Pro 5G') => [
            'color' => 'Oliver Green',
            'storage' => '256GB',
            'ram' => '8GB',
            'display_size' => '6.67-inch AMOLED',
            'processor' => 'Snapdragon 7s Gen 2',
            'rear_camera' => '200MP + 8MP + 2MP',
            'front_camera' => '16MP',
            'battery' => '5100mAh',
            'operating_system' => 'Android',
            'connectivity' => '5G, Wi-Fi 5, Bluetooth 5.2',
            ],
        ];
    }

function mergeProductDetails($product)
{
    $defaults = [
        'color' => '',
        'storage' => '',
        'ram' => '',
        'display_size' => '',
        'processor' => '',
        'rear_camera' => '',
        'front_camera' => '',
        'battery' => '',
        'operating_system' => '',
        'connectivity' => '',
    ];

    $product = array_merge($defaults, $product);
    $detailsMap = getDemoProductDetails();
    $productKey = buildProductKey($product['brand'] ?? '', $product['title'] ?? '');
    $detailFields = array_keys($defaults);

    if (isset($detailsMap[$productKey])) {
        foreach ($detailFields as $field) {
            if ($product[$field] === null || $product[$field] === '') {
                $product[$field] = $detailsMap[$productKey][$field] ?? '';
            }
        }
    }

    return $product;
}

function getFallbackProducts()
{
    $products = [
        ['id' => 1, 'brand' => 'Apple', 'title' => 'iPhone 17 Pro Max', 'url' => 'assets/images/phones/Apple IPhone 17 Pro Max.jpg', 'discount_price' => 8999.00, 'current_price' => 9999.00, 'description' => 'Big display, flagship camera, premium finish.', 'stock' => 8],
        ['id' => 2, 'brand' => 'Apple', 'title' => 'iPhone 17 Pro', 'url' => 'assets/images/phones/Apple IPhone 17 Pro.jpg', 'discount_price' => 0, 'current_price' => 6499.00, 'description' => 'Pro performance with a lighter compact feel.', 'stock' => 9],
        ['id' => 3, 'brand' => 'Apple', 'title' => 'iPhone 17', 'url' => 'assets/images/phones/Apple IPhone 17.jpg', 'discount_price' => 4799.00, 'current_price' => 4999.00, 'description' => 'Balanced everyday flagship for most buyers.', 'stock' => 7],
        ['id' => 4, 'brand' => 'Apple', 'title' => 'iPhone 17e', 'url' => 'assets/images/phones/Apple IPhone 17e.jpg', 'discount_price' => 3899.00, 'current_price' => 3999.00, 'description' => 'Apple experience at a lower entry price.', 'stock' => 12],
        ['id' => 5, 'brand' => 'Apple', 'title' => 'iPhone Air', 'url' => 'assets/images/phones/Apple IPhone Air.jpg', 'discount_price' => 4999.00, 'current_price' => 5999.00, 'description' => 'Slim design with premium everyday performance.', 'stock' => 6],
        ['id' => 6, 'brand' => 'Apple', 'title' => 'iPhone 15', 'url' => 'assets/images/phones/iphone15.jpg', 'discount_price' => 2599.00, 'current_price' => 2999.00, 'description' => 'Great value Apple pick for daily use.', 'stock' => 13],
        ['id' => 7, 'brand' => 'Samsung', 'title' => 'Galaxy S24 Ultra', 'url' => 'assets/images/phones/s24ultra.jpg', 'discount_price' => 5199.00, 'current_price' => 6099.00, 'description' => 'Ultra camera system and top-end Galaxy power.', 'stock' => 10],
        ['id' => 8, 'brand' => 'Samsung', 'title' => 'Galaxy Z Fold5 5G', 'url' => 'assets/images/phones/Samsung Galaxy Z Fold5 5G Phantom Black 6,299.00 Normal.jpg', 'discount_price' => 0, 'current_price' => 7299.00, 'description' => 'Foldable productivity flagship for power users.', 'stock' => 4],
        ['id' => 9, 'brand' => 'Samsung', 'title' => 'Galaxy A55', 'url' => 'assets/images/phones/samsunga55.jpg', 'discount_price' => 1899.00, 'current_price' => 1999.00, 'description' => 'Reliable mid-range Samsung with modern design.', 'stock' => 15],
        ['id' => 10, 'brand' => 'Samsung', 'title' => 'Galaxy S26 Ultra', 'url' => 'assets/images/phones/s26ultra.jpg', 'discount_price' => 6699.00, 'current_price' => 6799.00, 'description' => 'Fan Edition balance of features and value.', 'stock' => 10],
        ['id' => 11, 'brand' => 'vivo', 'title' => 'V70', 'url' => 'assets/images/showcase/v70.png', 'discount_price' => 2099.00, 'current_price' => 2199.00, 'description' => 'Stylish camera phone with premium curved display.', 'stock' => 16],
        ['id' => 12, 'brand' => 'vivo', 'title' => 'V70 FE', 'url' => 'assets/images/showcase/v70-fe.png', 'discount_price' => 0, 'current_price' => 1799.00, 'description' => 'Fashion-forward vivo option with value pricing.', 'stock' => 18],
        ['id' => 13, 'brand' => 'vivo', 'title' => 'Y21 5G', 'url' => 'assets/images/showcase/y21-5g.png', 'discount_price' => 0, 'current_price' => 599.00, 'description' => 'Budget 5G phone for everyday essentials.', 'stock' => 20],
        ['id' => 14, 'brand' => 'vivo', 'title' => 'V70 5G', 'url' => 'assets/images/phones/vivo v70 5G.jpg', 'discount_price' => 0, 'current_price' => 1999.00, 'description' => 'Smooth vivo all-rounder with fast connectivity.', 'stock' => 14],
        ['id' => 15, 'brand' => 'Google', 'title' => 'Pixel 10', 'url' => 'assets/images/phones/Google Pixel 10.jpg', 'discount_price' => 0, 'current_price' => 4499.00, 'description' => 'Clean Android and dependable Pixel camera.', 'stock' => 6],
        ['id' => 16, 'brand' => 'Google', 'title' => 'Pixel 10 Pro', 'url' => 'assets/images/phones/Google Pixel 10 Pro.jpg', 'discount_price' => 5299.00, 'current_price' => 5499.00, 'description' => 'Pro-level photography with Google software features.', 'stock' => 5],
        ['id' => 17, 'brand' => 'HONOR', 'title' => 'X9d 5G', 'url' => 'assets/images/phones/HONOR x9d 5G.jpg', 'discount_price' => 1499.00, 'current_price' => 2146.00, 'description' => 'Slim durable HONOR option with strong battery life.', 'stock' => 17],
        ['id' => 18, 'brand' => 'OPPO', 'title' => 'Find X9 Pro', 'url' => 'assets/images/phones/oppofindx9pro.jpg', 'discount_price' => 4999.00, 'current_price' => 5099.00, 'description' => 'Fast charging and sleek OPPO flagship styling.', 'stock' => 7],
        ['id' => 19, 'brand' => 'Huawei', 'title' => 'Pura 70', 'url' => 'assets/images/phones/pura70.jpg', 'discount_price' => 2799.00, 'current_price' => 2999.00, 'description' => 'Premium Huawei camera phone with elegant finish.', 'stock' => 8],
        ['id' => 20, 'brand' => 'Xiaomi', 'title' => '14 Ultra', 'url' => 'assets/images/phones/xiaomi14Ultra.jpg', 'discount_price' => 3999.00, 'current_price' => 5199.00, 'description' => 'Flagship Xiaomi performance at strong value.', 'stock' => 9],
        ['id' => 21, 'brand' => 'HONOR', 'title' => 'HONOR 400 Pro', 'url' => 'assets/images/phones/HONOR400Pro.jpg', 'discount_price' => 2399.00, 'current_price' => 3299.00, 'description' => 'Premium HONOR phone with strong camera and smooth performance.', 'stock' => 10],
        ['id' => 22, 'brand' => 'HONOR', 'title' => 'HONOR Magic 8 Pro', 'url' => 'assets/images/phones/HONORMagic8Pro.jpg', 'discount_price' => 4599.00, 'current_price' => 6489.00, 'description' => 'Flagship HONOR model with premium display and advanced photography.', 'stock' => 8],
        ['id' => 23, 'brand' => 'HONOR', 'title' => 'HONOR 600 Lite', 'url' => 'assets/images/phones/HONOR600Lite.jpg', 'discount_price' => 0, 'current_price' => 1498.00, 'description' => 'Affordable HONOR option for everyday use and long battery life.', 'stock' => 14],
        ['id' => 24, 'brand' => 'Huawei', 'title' => 'Huawei Mate 80 Pro', 'url' => 'assets/images/phones/HuaweiMate80Pro.jpg', 'discount_price' => 0, 'current_price' => 3999.00, 'description' => 'High-end Huawei flagship with strong productivity and premium design.', 'stock' => 7],
        ['id' => 25, 'brand' => 'Huawei', 'title' => 'Huawei Mate XT Ultimate Edition', 'url' => 'assets/images/phones/HuaweiMateXTUltimateEdition.jpg', 'discount_price' => 0, 'current_price' => 14999.00, 'description' => 'Luxury foldable Huawei device with large flexible display.', 'stock' => 3],
        ['id' => 26, 'brand' => 'Huawei', 'title' => 'Huawei Pura 80 Ultra', 'url' => 'assets/images/phones/HuaweiPura80Ultra.jpg', 'discount_price' => 0, 'current_price' => 4799.00, 'description' => 'Ultra camera-focused Huawei model with premium materials.', 'stock' => 6],
        ['id' => 27, 'brand' => 'OPPO', 'title' => 'OPPO Reno15 Pro 5G', 'url' => 'assets/images/phones/OPPOReno15Pro5G.jpg', 'discount_price' => 0, 'current_price' => 2999.00, 'description' => 'Stylish OPPO Reno series phone with strong cameras and fast charging.', 'stock' => 11],
        ['id' => 28, 'brand' => 'OPPO', 'title' => 'OPPO Reno14 Pro 5G', 'url' => 'assets/images/phones/OPPOReno14Pro5G.jpg', 'discount_price' => 0, 'current_price' => 2999.00, 'description' => 'Balanced Reno model with premium display and smooth daily performance.', 'stock' => 12],
        ['id' => 29, 'brand' => 'OPPO', 'title' => 'OPPO A6 Pro 5G', 'url' => 'assets/images/phones/OPPOA6Pro5G.jpg', 'discount_price' => 0, 'current_price' => 1199.00, 'description' => 'Budget OPPO 5G phone with good battery life and modern design.', 'stock' => 16],
        ['id' => 30, 'brand' => 'OPPO', 'title' => 'OPPO A5 Pro 5G', 'url' => 'assets/images/phones/OPPOA5Pro5G.jpg', 'discount_price' => 0, 'current_price' => 1099.00, 'description' => 'Entry-level OPPO 5G model for everyday communication and media.', 'stock' => 18],
        ['id' => 31, 'brand' => 'Xiaomi', 'title' => 'Xiaomi 17 Ultra', 'url' => 'assets/images/phones/Xiaomi17Ultra.jpg', 'discount_price' => 0, 'current_price' => 5999.00, 'description' => 'Flagship Xiaomi Ultra phone with powerful hardware and premium cameras.', 'stock' => 8],
        ['id' => 32, 'brand' => 'Xiaomi', 'title' => 'Xiaomi 15T Pro', 'url' => 'assets/images/phones/Xiaomi15TPro.jpg', 'discount_price' => 0, 'current_price' => 3499.00, 'description' => 'Fast and powerful Xiaomi T series model with strong value.', 'stock' => 13],
        ['id' => 33, 'brand' => 'REDMI', 'title' => 'REDMI Note 15 Pro+ 5G', 'url' => 'assets/images/phones/REDMINote15Pro+5G.jpg', 'discount_price' => 0, 'current_price' => 1899.00, 'description' => 'Balanced REDMI phone with smooth display and strong battery life.', 'stock' => 15],
        ['id' => 34, 'brand' => 'POCO', 'title' => 'POCO F8 Ultra', 'url' => 'assets/images/phones/POCOF8Ultra.jpg', 'discount_price' => 0, 'current_price' => 3599.00, 'description' => 'High-performance POCO flagship with strong gaming power.', 'stock' => 10],
        ['id' => 35, 'brand' => 'POCO', 'title' => 'POCO M8 5G', 'url' => 'assets/images/phones/POCOM85G.jpg', 'discount_price' => 0, 'current_price' => 999.00, 'description' => 'Affordable POCO 5G phone for daily use and entertainment.', 'stock' => 18],
        ['id' => 36, 'brand' => 'REDMI', 'title' => 'Redmi Note 14 Pro+ 5G', 'url' => 'assets/images/phones/RedmiNote14Pro+5G.jpg', 'discount_price' => 0, 'current_price' => 1899.00, 'description' => 'Premium Redmi Note model with fast charging and strong cameras.', 'stock' => 12],
        ['id' => 37, 'brand' => 'REDMI', 'title' => 'Redmi Note 13 Pro 5G', 'url' => 'assets/images/phones/RedmiNote13Pro5G.jpg', 'discount_price' => 0, 'current_price' => 1399.00, 'description' => 'Value Redmi phone with sharp display and dependable performance.', 'stock' => 16],
    ];

    foreach ($products as $index => $product) {
        $products[$index] = mergeProductDetails($product);
    }

    return $products;
}

function getCatalogProducts($pdo)
{
    if ($pdo) {
        try {
            $sql = 'SELECT * FROM products ORDER BY brand, title';
            $statement = $pdo->query($sql);
            $products = $statement->fetchAll(PDO::FETCH_ASSOC);

            if ($products) {
                foreach ($products as $index => $product) {
                    $products[$index] = mergeProductDetails($product);

                    $images = getProductImages($pdo, $product['id']);
                    if (!empty($images)) {
                        $products[$index]['images'] = $images;
                        // Keep products.url as the main image, product_images are additional images
                        $products[$index]['images'] = array_merge([[
                            'url' => $product['url'],
                            'is_primary' => 1,
                        ]], $images);
                    } else {
                        $products[$index]['images'] = [[
                            'url' => $product['url'],
                            'is_primary' => 1,
                        ]];
                    }

                    $products[$index]['average_rating'] = getProductAverageRating($pdo, $product['id']);
                    $products[$index]['review_count'] = count(getProductReviews($pdo, $product['id']));
                }

                return $products;
            }
        } catch (Exception $e) {
            // use fallback data
        }
    }

    return getFallbackProducts();
}

function findCatalogProductById($pdo, $productId)
{
    $productId = (int)$productId;

    if ($pdo) {
        try {
            $statement = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
            $statement->execute([$productId]);
            $product = $statement->fetch(PDO::FETCH_ASSOC);

            if ($product) {
                $product = mergeProductDetails($product);

                $images = getProductImages($pdo, $productId);
                if (!empty($images)) {
                    $product['images'] = $images;
                    // Keep products.url as the main image, product_images are additional images
                    $product['images'] = array_merge([[
                        'url' => $product['url'],
                        'is_primary' => 1,
                    ]], $images);
                } else {
                    $product['images'] = [[
                        'url' => $product['url'] ?? '',
                        'is_primary' => 1,
                    ]];
                }

                $product['reviews'] = getProductReviews($pdo, $productId);
                $product['average_rating'] = getProductAverageRating($pdo, $productId);
                $product['review_count'] = count($product['reviews']);

                return $product;
            }
        } catch (Exception $e) {
            // use fallback data
        }
    }

    foreach (getFallbackProducts() as $product) {
        if ((int)$product['id'] === $productId) {
            return $product;
        }
    }

    return null;
}
