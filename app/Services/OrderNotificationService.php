<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\SaleOrder;
use InvalidArgumentException;
use Illuminate\Support\Facades\Cache;

class OrderNotificationService
{
    private const ORDER_MODELS = [
        'purchase' => PurchaseOrder::class,
        'sale' => SaleOrder::class,
    ];

    public function unreadCounts(int $adminId): array
    {
        return [
            'purchase' => $this->unreadCount($adminId, 'purchase'),
            'sale' => $this->unreadCount($adminId, 'sale'),
        ];
    }

    public function markViewed(int $adminId, string $type): void
    {
        $model = $this->modelFor($type);
        $cursorKey = $this->cursorKey($adminId, $type);

        Cache::lock($this->lockKey($adminId, $type), 10)->block(5, function () use ($model, $cursorKey) {
            $currentCursor = (int) Cache::get($cursorKey, 0);
            $latestOrderId = (int) ($model::query()->max('id') ?? 0);

            Cache::forever($cursorKey, max($currentCursor, $latestOrderId));
        });
    }

    private function unreadCount(int $adminId, string $type): int
    {
        $model = $this->modelFor($type);
        $cursorKey = $this->cursorKey($adminId, $type);

        if (Cache::get($cursorKey) === null) {
            Cache::lock($this->lockKey($adminId, $type), 10)->block(5, function () use ($model, $cursorKey) {
                if (Cache::get($cursorKey) === null) {
                    $latestOrderId = (int) ($model::query()->max('id') ?? 0);
                    Cache::forever($cursorKey, $latestOrderId);
                }
            });
        }

        $lastViewedOrderId = (int) Cache::get($cursorKey, 0);

        return $model::query()
            ->where('id', '>', $lastViewedOrderId)
            ->count();
    }

    private function modelFor(string $type): string
    {
        if (!isset(self::ORDER_MODELS[$type])) {
            throw new InvalidArgumentException('Unsupported order notification type.');
        }

        return self::ORDER_MODELS[$type];
    }

    private function cursorKey(int $adminId, string $type): string
    {
        return "order-notifications:admin:{$adminId}:{$type}:last-viewed-id";
    }

    private function lockKey(int $adminId, string $type): string
    {
        return "order-notifications:admin:{$adminId}:{$type}:lock";
    }
}
