<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    private const MANAGER_ROLES = ['manager', 'admin'];
    private const ALLOWED_STATUSES = ['new', 'processing', 'ready', 'completed', 'cancelled'];

    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with(['items', 'history'])
            ->latest()
            ->get()
            ->map(fn (Order $order) => $this->formatOrder($order));

        return response()->json([
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless($this->canAccessOrder($request, $order), 403);

        return response()->json([
            'order' => $this->formatOrder($order->load(['items', 'history.author', 'user'])),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.productId' => ['nullable'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.type' => ['required', 'string', 'max:255'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.params' => ['nullable', 'array'],
            'items.*.images' => ['nullable', 'array'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'deliveryPrice' => ['required', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'delivery' => ['nullable', 'array'],
            'payment' => ['nullable', 'array'],
            'contact' => ['nullable', 'array'],
            'comment' => ['nullable', 'string'],
        ]);

        $order = DB::transaction(function () use ($request, $validated) {
            $order = Order::query()->create([
                'user_id' => $request->user()->id,
                'status' => 'new',
                'subtotal' => $validated['subtotal'],
                'delivery_price' => $validated['deliveryPrice'],
                'total' => $validated['total'],
                'delivery' => $validated['delivery'] ?? [],
                'payment' => $validated['payment'] ?? [],
                'contact' => $validated['contact'] ?? [],
                'comment' => $validated['comment'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $product = Product::query()
                    ->where('type', $item['productId'] ?? $item['type'])
                    ->orWhere('slug', $item['productId'] ?? $item['type'])
                    ->first();

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product?->id,
                    'name' => $item['name'],
                    'type' => $item['type'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'] ?? 1,
                    'params' => $item['params'] ?? [],
                    'images' => $item['images'] ?? [],
                ]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'changed_by' => $request->user()->id,
                'old_status' => null,
                'new_status' => 'new',
                'comment' => 'Заказ создан клиентом.',
            ]);

            return $order->load(['items', 'history']);
        });

        return response()->json([
            'message' => 'Заказ успешно создан.',
            'order' => $this->formatOrder($order),
        ], 201);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string'],
            'comment' => ['nullable', 'string'],
        ]);

        abort_unless(in_array($validated['status'], self::ALLOWED_STATUSES, true), 422);
        abort_unless($this->canChangeStatus($request, $order, $validated['status']), 403);

        $oldStatus = $order->status;
        $order->update([
            'status' => $validated['status'],
        ]);

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'changed_by' => $request->user()->id,
            'old_status' => $oldStatus,
            'new_status' => $validated['status'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json([
            'message' => 'Статус заказа обновлен.',
            'order' => $this->formatOrder($order->fresh(['items', 'history.author', 'user'])),
        ]);
    }

    private function canAccessOrder(Request $request, Order $order): bool
    {
        return $order->user_id === $request->user()->id || $this->isManager($request);
    }

    private function isManager(Request $request): bool
    {
        return in_array($request->user()->role?->slug, self::MANAGER_ROLES, true);
    }

    private function canChangeStatus(Request $request, Order $order, string $newStatus): bool
    {
        if ($this->isManager($request)) {
            return true;
        }

        if ($order->user_id !== $request->user()->id) {
            return false;
        }

        if ($newStatus === 'cancelled' && $order->status === 'new') {
            return true;
        }

        return $newStatus === 'completed' && $order->status === 'ready';
    }

    private function formatOrder(Order $order): array
    {
        return [
            'id' => $order->id,
            'userId' => $order->user_id,
            'status' => $order->status,
            'subtotal' => (float) $order->subtotal,
            'deliveryPrice' => (float) $order->delivery_price,
            'total' => (float) $order->total,
            'date' => optional($order->created_at)->toIso8601String(),
            'delivery' => $order->delivery ?? new \stdClass(),
            'payment' => $order->payment ?? new \stdClass(),
            'contact' => $order->contact ?? new \stdClass(),
            'comment' => $order->comment,
            'items' => $order->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'productId' => $item->product_id,
                'name' => $item->name,
                'type' => $item->type,
                'price' => (float) $item->price,
                'quantity' => $item->quantity,
                'params' => $item->params ?? new \stdClass(),
                'images' => $item->images ?? [],
            ])->values()->all(),
            'history' => $order->history->map(fn (OrderStatusHistory $entry) => [
                'id' => $entry->id,
                'from' => $entry->old_status,
                'to' => $entry->new_status,
                'comment' => $entry->comment,
                'changedBy' => $entry->author?->name,
                'createdAt' => $entry->created_at?->toIso8601String(),
            ])->values()->all(),
            'user' => $order->relationLoaded('user') && $order->user
                ? [
                    'id' => $order->user->id,
                    'name' => $order->user->name,
                    'email' => $order->user->email,
                    'phone' => $order->user->phone,
                ]
                : null,
        ];
    }
}
