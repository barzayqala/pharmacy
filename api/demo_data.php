<?php
declare(strict_types=1);

function demo_products(): array
{
    return [
        [
            'product_id' => 1,
            'product_name' => 'Paracetamol 500 mg',
            'product_type' => 'medicine',
            'strength' => '500 mg',
            'unit' => 'tablet',
            'unit_price' => 750,
            'image_url' => null,
            'image_credit_url' => null,
            'image_license' => null,
            'stock' => 42,
        ],
        [
            'product_id' => 2,
            'product_name' => 'Ibuprofen 200 mg',
            'product_type' => 'medicine',
            'strength' => '200 mg',
            'unit' => 'tablet',
            'unit_price' => 1000,
            'image_url' => null,
            'image_credit_url' => null,
            'image_license' => null,
            'stock' => 18,
        ],
        [
            'product_id' => 3,
            'product_name' => 'Vitamin C 500 mg',
            'product_type' => 'medicine',
            'strength' => '500 mg',
            'unit' => 'tablet',
            'unit_price' => 1250,
            'image_url' => null,
            'image_credit_url' => null,
            'image_license' => null,
            'stock' => 0,
        ],
        [
            'product_id' => 4,
            'product_name' => 'Sample mouth rinse',
            'product_type' => 'oral_care',
            'strength' => null,
            'unit' => 'bottle',
            'unit_price' => 1500,
            'image_url' => null,
            'image_credit_url' => null,
            'image_license' => null,
            'stock' => 10,
        ],
    ];
}

function demo_expired_batches(): array
{
    return [
        [
            'product_name' => 'Demo saline spray',
            'expiry_date' => '2025-10-01',
            'quantity' => 2,
        ],
    ];
}

function demo_sales(): array
{
    $today = new DateTimeImmutable('today');
    $yesterday = $today->modify('-1 day');

    return [
        [
            'sale_id' => 9002,
            'sale_date' => $today->format('Y-m-d'),
            'sale_time' => '10:15:00',
            'total_amount' => 1750,
            'product_name' => 'Paracetamol 500 mg',
            'product_id' => 1,
            'quantity' => 1,
            'unit_price' => 750,
            'line_total' => 750,
        ],
        [
            'sale_id' => 9002,
            'sale_date' => $today->format('Y-m-d'),
            'sale_time' => '10:15:00',
            'total_amount' => 1750,
            'product_name' => 'Ibuprofen 200 mg',
            'product_id' => 2,
            'quantity' => 1,
            'unit_price' => 1000,
            'line_total' => 1000,
        ],
        [
            'sale_id' => 9001,
            'sale_date' => $yesterday->format('Y-m-d'),
            'sale_time' => '16:40:00',
            'total_amount' => 1250,
            'product_name' => 'Vitamin C 500 mg',
            'product_id' => 3,
            'quantity' => 1,
            'unit_price' => 1250,
            'line_total' => 1250,
        ],
    ];
}
