<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class BestSellers extends BaseWidget
{
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 'full';
    protected static ?string $heading = 'Best sellers';

    public function table(Table $table): Table
    {
        return $table
            ->query(Product::query()->with('category')->orderByDesc('sold_count')->limit(6))
            ->paginated(false)
            ->columns([
                Tables\Columns\ImageColumn::make('images')->label('')->disk('public')->limit(1)->square()->size(44)
                    ->defaultImageUrl(asset('img/no-photo.svg')),
                Tables\Columns\TextColumn::make('name')->wrap()->lineClamp(2)->weight('medium')
                    ->description(fn (Product $p) => $p->category?->name),
                Tables\Columns\TextColumn::make('sold_count')->label('Sold')->badge()->color('success'),
                Tables\Columns\TextColumn::make('stock')->label('Left')->badge()
                    ->color(fn ($state) => $state <= 2 ? 'danger' : 'gray'),
            ])
            ->recordUrl(fn (Product $p) => ProductResource::getUrl('edit', ['record' => $p]));
    }
}
