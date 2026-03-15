<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    private const MANAGER_ROLES = ['manager', 'admin'];

    public function statistics(Request $request): JsonResponse
    {
        $this->ensureManager($request);

        $orders = Order::query()->get();
        $totalOrders = $orders->count();
        $totalRevenue = (float) $orders->sum('total');
        $averageOrder = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;
        $totalUsers = User::query()
            ->whereHas('role', fn ($query) => $query->whereNotIn('slug', self::MANAGER_ROLES))
            ->count();

        return response()->json([
            'statistics' => [
                'totalOrders' => $totalOrders,
                'totalRevenue' => $totalRevenue,
                'averageOrder' => round($averageOrder, 2),
                'totalUsers' => $totalUsers,
                'newOrdersCount' => $orders->where('status', 'new')->count(),
                'processingOrdersCount' => $orders->where('status', 'processing')->count(),
                'readyOrdersCount' => $orders->where('status', 'ready')->count(),
                'completedOrdersCount' => $orders->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $this->ensureManager($request);

        $orders = Order::query()
            ->with(['items', 'history.author', 'user'])
            ->latest()
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'status' => $order->status,
                'date' => $order->created_at?->toIso8601String(),
                'total' => (float) $order->total,
                'delivery' => $order->delivery ?? new \stdClass(),
                'payment' => $order->payment ?? new \stdClass(),
                'contact' => $order->contact ?? new \stdClass(),
                'comment' => $order->comment,
                'user' => [
                    'id' => $order->user?->id,
                    'name' => $order->user?->name,
                    'email' => $order->user?->email,
                    'phone' => $order->user?->phone,
                ],
                'items' => $order->items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'type' => $item->type,
                    'price' => (float) $item->price,
                    'quantity' => $item->quantity,
                    'params' => $item->params ?? new \stdClass(),
                    'images' => $item->images ?? [],
                ])->values()->all(),
            ]);

        return response()->json([
            'orders' => $orders,
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $this->ensureManager($request);

        $users = User::query()
            ->with('role')
            ->latest()
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role?->slug ?? 'client',
                'isActive' => $user->is_active,
                'createdAt' => $user->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'users' => $users,
        ]);
    }

    public function calculations(Request $request): JsonResponse
    {
        $this->ensureManager($request);

        $calculations = \App\Models\Calculation::query()
            ->with('user')
            ->latest()
            ->get()
            ->map(fn (\App\Models\Calculation $calculation) => [
                'id' => $calculation->id,
                'name' => $calculation->name,
                'productType' => $calculation->product_type,
                'paperType' => $calculation->paper_type,
                'paperWeight' => $calculation->paper_weight,
                'colorType' => $calculation->color_type,
                'circulation' => $calculation->circulation,
                'price' => (float) $calculation->price,
                'date' => $calculation->created_at?->format('d.m.Y H:i'),
                'user' => [
                    'id' => $calculation->user?->id,
                    'name' => $calculation->user?->name,
                    'email' => $calculation->user?->email,
                ],
            ]);

        return response()->json([
            'calculations' => $calculations,
        ]);
    }

    public function destroyUser(Request $request, User $user): JsonResponse
    {
        $this->ensureManager($request);

        if (in_array($user->role?->slug, self::MANAGER_ROLES, true)) {
            return response()->json([
                'message' => 'Нельзя удалить менеджера или администратора.',
            ], 422);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user): void {
            $user->calculations()->delete();
            $user->orders()->each(function ($order): void {
                $order->history()->delete();
                $order->items()->delete();
            });
            $user->orders()->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Пользователь удален.',
        ]);
    }

    private function ensureManager(Request $request): void
    {
        abort_unless(in_array($request->user()->role?->slug, self::MANAGER_ROLES, true), 403);
    }
}
