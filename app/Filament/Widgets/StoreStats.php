<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStats extends BaseWidget
{
    protected static ?int $sort = 0;
    protected static ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $live = fn () => Order::where('status', '!=', 'cancelled');

        $today = $live()->whereDate('created_at', today());
        $month = $live()->where('created_at', '>=', now()->startOfMonth())->sum('total');
        $lastMonth = $live()->whereBetween('created_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->sum('total');
        $trend = $lastMonth > 0 ? round(($month - $lastMonth) / $lastMonth * 100) : null;

        $spark = collect(range(13, 0))->map(fn ($d) => (int) $live()->whereDate('created_at', today()->subDays($d))->sum('total'))->all();

        $pending = Order::where('status', 'pending')->count();
        $low = Product::where('is_active', true)->where('stock', '<=', 2)->count();

        return [
            Stat::make('Orders today', $today->count())
                ->description('Rs '.number_format((clone $today)->sum('total')).' today')
                ->descriptionIcon('heroicon-o-shopping-bag')
                ->color('primary'),
            Stat::make('Sales this month', 'Rs '.number_format($month))
                ->description($trend === null ? 'Last 14 days' : ($trend >= 0 ? "+{$trend}% vs last month" : "{$trend}% vs last month"))
                ->descriptionIcon($trend !== null && $trend < 0 ? 'heroicon-o-arrow-trending-down' : 'heroicon-o-arrow-trending-up')
                ->chart($spark)
                ->color($trend !== null && $trend < 0 ? 'danger' : 'success'),
            Stat::make('Waiting to confirm', $pending)
                ->description($pending ? 'Tap Orders to confirm' : 'All caught up')
                ->descriptionIcon('heroicon-o-clock')
                ->color($pending ? 'warning' : 'success')
                ->url(\App\Filament\Resources\OrderResource::getUrl('index', ['tableFilters' => ['status' => ['values' => ['pending']]]])),
            Stat::make('Low stock', $low)
                ->description('Products with 2 or fewer left')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color($low ? 'danger' : 'success')
                ->url(\App\Filament\Resources\ProductResource::getUrl('index', ['tableFilters' => ['low_stock' => ['isActive' => true]]])),
        ];
    }
}
