<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestOrders extends BaseWidget
{
    protected static ?int $sort = 1;
    protected int|string|array $columnSpan = 'full';
    protected static ?string $heading = 'Latest orders';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest()->limit(8))
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('number')->weight('semibold')
                    ->description(fn (Order $o) => $o->customer_name.' · '.$o->city),
                Tables\Columns\TextColumn::make('total')->money('PKR', locale: 'en_PK')->alignEnd(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => OrderResource::statusColor($state)),
                Tables\Columns\TextColumn::make('created_at')->since()->label('Placed')->visibleFrom('sm'),
            ])
            ->recordUrl(fn (Order $o) => OrderResource::getUrl('edit', ['record' => $o]))
            ->emptyStateHeading('No orders yet')
            ->emptyStateDescription('New website orders will appear here.');
    }
}
