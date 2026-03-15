<?php

namespace Database\Seeders;

use App\Models\Calculation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect([
            ['name' => 'Клиент', 'slug' => 'client'],
            ['name' => 'Менеджер', 'slug' => 'manager'],
            ['name' => 'Администратор', 'slug' => 'admin'],
        ])->mapWithKeys(function (array $role) {
            $model = Role::query()->updateOrCreate(['slug' => $role['slug']], $role);

            return [$role['slug'] => $model];
        });

        $products = collect([
            [
                'name' => 'Визитки',
                'slug' => 'vizitki',
                'type' => 'visiting-card',
                'category' => 'visiting-cards',
                'description' => 'Стандартные визитки 90x50мм',
                'base_price' => 500,
                'popular' => true,
                'image' => 'id-card',
                'image_url' => 'https://images.unsplash.com/photo-1561070791-2526d30994b5?w=400&h=300&fit=crop',
                'sort_order' => 10,
            ],
            [
                'name' => 'Листовки А4',
                'slug' => 'listovki-a4',
                'type' => 'flyer',
                'category' => 'flyers',
                'description' => 'Листовки формата А4',
                'base_price' => 1200,
                'popular' => true,
                'image' => 'file-alt',
                'image_url' => 'https://images.unsplash.com/photo-1586953208448-b95a79798f07?w=400&h=300&fit=crop',
                'sort_order' => 20,
            ],
            [
                'name' => 'Брошюры А5',
                'slug' => 'broshyury-a5',
                'type' => 'booklet',
                'category' => 'booklets',
                'description' => 'Брошюры с цветной печатью',
                'base_price' => 2500,
                'popular' => false,
                'image' => 'book',
                'image_url' => 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=400&h=300&fit=crop',
                'sort_order' => 30,
            ],
            [
                'name' => 'Плакаты А3',
                'slug' => 'plakaty-a3',
                'type' => 'poster',
                'category' => 'posters',
                'description' => 'Яркие плакаты для мероприятий',
                'base_price' => 800,
                'popular' => true,
                'image' => 'image',
                'image_url' => 'https://images.unsplash.com/photo-1611224923853-80b023f02d71?w=400&h=300&fit=crop',
                'sort_order' => 40,
            ],
        ])->mapWithKeys(function (array $product) {
            $model = Product::query()->updateOrCreate(['type' => $product['type']], $product);

            return [$product['type'] => $model];
        });

        $client = User::query()->updateOrCreate(
            ['email' => 'demo@example.com'],
            [
                'role_id' => $roles['client']->id,
                'name' => 'Иван Иванов',
                'phone' => '+79991234567',
                'address' => 'Сергиев Посад, проспект Красной Армии, 1',
                'password' => 'demo1234',
                'is_active' => true,
            ]
        );

        $guest = User::query()->updateOrCreate(
            ['email' => 'guest'],
            [
                'role_id' => $roles['client']->id,
                'name' => 'Клиент',
                'phone' => 'guest',
                'password' => 'guest123',
                'is_active' => true,
            ]
        );

        $manager = User::query()->updateOrCreate(
            ['email' => 'manager'],
            [
                'role_id' => $roles['manager']->id,
                'name' => 'Менеджер',
                'phone' => 'manager',
                'password' => 'manager123',
                'is_active' => true,
            ]
        );

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@printhub.ru'],
            [
                'role_id' => $roles['admin']->id,
                'name' => 'Администратор',
                'phone' => '+74950000000',
                'password' => 'admin123',
                'is_active' => true,
            ]
        );

        Calculation::query()->updateOrCreate(
            ['user_id' => $client->id, 'name' => 'Визитки для менеджера'],
            [
                'product_id' => $products['visiting-card']->id,
                'product_type' => 'visiting-card',
                'paper_type' => 'coated',
                'paper_weight' => '300',
                'color_type' => '4+4',
                'circulation' => 500,
                'price' => 4200,
                'params' => [
                    'paperType' => 'coated',
                    'paperWeight' => '300',
                    'colorType' => '4+4',
                    'circulation' => 500,
                ],
                'images' => [],
            ]
        );

        $order = Order::query()->updateOrCreate(
            ['user_id' => $client->id, 'comment' => 'Позвонить перед выдачей'],
            [
                'status' => 'processing',
                'subtotal' => 4200,
                'delivery_price' => 0,
                'total' => 4200,
                'delivery' => [
                    'city' => 'Сергиев Посад',
                    'street' => 'Проспект Красной Армии, 1',
                    'postcode' => '141300',
                    'comment' => '',
                    'method' => 'pickup',
                ],
                'payment' => [
                    'method' => 'cash',
                ],
                'contact' => [
                    'name' => $client->name,
                    'phone' => $client->phone,
                    'email' => $client->email,
                ],
            ]
        );

        OrderItem::query()->updateOrCreate(
            ['order_id' => $order->id, 'name' => 'Визитки'],
            [
                'product_id' => $products['visiting-card']->id,
                'type' => 'visiting-card',
                'price' => 4200,
                'quantity' => 1,
                'params' => [
                    'paperType' => 'coated',
                    'paperWeight' => '300',
                    'colorType' => '4+4',
                    'circulation' => 500,
                ],
                'images' => [],
            ]
        );

        OrderStatusHistory::query()->updateOrCreate(
            ['order_id' => $order->id, 'new_status' => 'new'],
            [
                'changed_by' => $client->id,
                'old_status' => null,
                'comment' => 'Заказ создан клиентом.',
            ]
        );

        OrderStatusHistory::query()->updateOrCreate(
            ['order_id' => $order->id, 'new_status' => 'processing'],
            [
                'changed_by' => $manager->id,
                'old_status' => 'new',
                'comment' => 'Макет проверен, заказ запущен в работу.',
            ]
        );

        User::query()->whereKey($guest->id)->update(['role_id' => $roles['client']->id]);
        User::query()->whereKey($admin->id)->update(['role_id' => $roles['admin']->id]);
    }
}
