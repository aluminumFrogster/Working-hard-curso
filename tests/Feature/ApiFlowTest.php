<?php

use App\Models\Order;

beforeEach(function () {
    $this->artisan('migrate:fresh', ['--seed' => true]);
});

test('products endpoint returns seeded catalog', function () {
    $response = $this->getJson('/api/products');

    $response
        ->assertOk()
        ->assertJsonPath('products.0.type', 'visiting-card');
});

test('demo user can log in and load profile', function () {
    $login = $this->postJson('/api/auth/login', [
        'login' => 'demo@example.com',
        'password' => 'demo1234',
    ]);

    $login->assertOk()->assertJsonPath('user.email', 'demo@example.com');

    $profile = $this->getJson('/api/profile');

    $profile->assertOk()->assertJsonPath('user.name', 'Иван Иванов');
});

test('authenticated user can save calculation and create order', function () {
    $this->postJson('/api/auth/login', [
        'login' => 'demo@example.com',
        'password' => 'demo1234',
    ])->assertOk();

    $this->postJson('/api/calculations', [
        'name' => 'Плакаты',
        'productType' => 'poster',
        'paperType' => 'coated',
        'paperWeight' => '170',
        'colorType' => '4+0',
        'circulation' => 200,
        'price' => 3200,
        'images' => [],
    ])->assertCreated()->assertJsonPath('calculation.productType', 'poster');

    $this->postJson('/api/orders', [
        'items' => [
            [
                'productId' => 'poster',
                'name' => 'Плакаты А3',
                'type' => 'poster',
                'price' => 3200,
                'quantity' => 1,
                'params' => [
                    'paperType' => 'coated',
                    'paperWeight' => '170',
                    'colorType' => '4+0',
                    'circulation' => 200,
                ],
                'images' => [],
            ],
        ],
        'subtotal' => 3200,
        'deliveryPrice' => 300,
        'total' => 3500,
        'delivery' => [
            'city' => 'Сергиев Посад',
            'street' => 'Проспект Красной Армии, 10',
            'postcode' => '141300',
            'comment' => '',
            'method' => 'courier',
        ],
        'payment' => [
            'method' => 'cash',
        ],
        'contact' => [
            'name' => 'Иван Иванов',
            'phone' => '+79991234567',
            'email' => 'demo@example.com',
        ],
        'comment' => 'Тестовый заказ',
    ])->assertCreated()->assertJsonPath('order.status', 'new');

    expect(Order::query()->count())->toBeGreaterThan(1);
});

test('manager can load admin statistics and orders', function () {
    $this->postJson('/api/auth/login', [
        'login' => 'manager',
        'password' => 'manager123',
    ])->assertOk();

    $this->getJson('/api/admin/statistics')
        ->assertOk()
        ->assertJsonStructure([
            'statistics' => [
                'totalOrders',
                'totalRevenue',
                'averageOrder',
                'totalUsers',
            ],
        ]);

    $this->getJson('/api/admin/orders')
        ->assertOk()
        ->assertJsonStructure([
            'orders' => [
                [
                    'id',
                    'status',
                    'items',
                    'user',
                ],
            ],
        ]);
});
