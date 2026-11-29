<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Support\Settings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationGroup = 'Sales';
    protected static ?int $navigationSort = 0;
    protected static ?string $recordTitleAttribute = 'number';

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'customer_name', 'phone'];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('status', 'pending')->count();

        return $n ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New orders waiting for confirmation';
    }

    public static function statusColor(string $status): string
    {
        return ['pending' => 'warning', 'confirmed' => 'info', 'shipped' => 'primary', 'delivered' => 'success', 'cancelled' => 'danger'][$status] ?? 'gray';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Group::make([
                Forms\Components\Section::make('Items')
                    ->schema([
                        Forms\Components\Placeholder::make('items_table')
                            ->hiddenLabel()
                            ->content(fn (?Order $record) => $record ? new HtmlString(view('admin.order-items', ['order' => $record])->render()) : null),
                    ]),
                Forms\Components\Section::make('Customer')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        Forms\Components\TextInput::make('customer_name')->required(),
                        Forms\Components\TextInput::make('phone')->tel()->required(),
                        Forms\Components\TextInput::make('email')->email(),
                        Forms\Components\TextInput::make('city')->required(),
                        Forms\Components\Textarea::make('address')->required()->rows(2)->columnSpanFull(),
                        Forms\Components\Placeholder::make('notes')->label('Customer note')
                            ->content(fn (?Order $record) => $record?->notes ?: '—')->columnSpanFull(),
                    ]),
            ])->columnSpan(['lg' => 2]),

            Forms\Components\Group::make([
                Forms\Components\Section::make('Status')
                    ->schema([
                        Forms\Components\Select::make('status')->options(Order::STATUSES)->required()->native(false)
                            ->helperText('Cancelling puts the items back in stock.'),
                        Forms\Components\ToggleButtons::make('payment_status')
                            ->options(['unpaid' => 'Unpaid', 'paid' => 'Paid'])
                            ->colors(['unpaid' => 'warning', 'paid' => 'success'])->inline()->required(),
                        Forms\Components\TextInput::make('tracking_number')->label('Courier tracking no.'),
                        Forms\Components\Textarea::make('admin_notes')->label('Private notes')->rows(3),
                    ]),
                Forms\Components\Section::make('Summary')
                    ->schema([
                        Forms\Components\Placeholder::make('payment')->content(fn (?Order $r) => $r?->paymentLabel()),
                        Forms\Components\Placeholder::make('placed')->label('Placed')->content(fn (?Order $r) => $r?->created_at?->format('d M Y, g:i A')),
                        Forms\Components\Placeholder::make('money')->label('Total')
                            ->content(fn (?Order $r) => $r ? new HtmlString('<strong style="font-size:1.25rem">Rs '.number_format($r->total).'</strong><br><small>Subtotal Rs '.number_format($r->subtotal).' + delivery Rs '.number_format($r->delivery_fee).'</small>') : null),
                    ]),
            ])->columnSpan(['lg' => 1]),
        ])->columns(['default' => 1, 'lg' => 3]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->searchable()->weight('semibold')
                    ->description(fn (Order $o) => $o->customer_name.' · '.$o->city),
                Tables\Columns\TextColumn::make('customer_name')->searchable()->visibleFrom('xl')->label('Customer'),
                Tables\Columns\TextColumn::make('phone')->searchable()->visibleFrom('lg')->copyable(),
                Tables\Columns\TextColumn::make('total')->money('PKR', locale: 'en_PK')->sortable()->alignEnd(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => static::statusColor($state)),
                Tables\Columns\TextColumn::make('payment_method')->label('Payment')->badge()->color('gray')
                    ->formatStateUsing(fn ($state) => $state === 'cod' ? 'COD' : 'Bank')->visibleFrom('md'),
                Tables\Columns\IconColumn::make('payment_status')->label('Paid')
                    ->icon(fn ($state) => $state === 'paid' ? 'heroicon-o-check-circle' : 'heroicon-o-clock')
                    ->color(fn ($state) => $state === 'paid' ? 'success' : 'gray')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('created_at')->label('Placed')->since()->sortable()->visibleFrom('sm')
                    ->tooltip(fn (Order $o) => $o->created_at->format('d M Y, g:i A')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(Order::STATUSES)->multiple(),
                Tables\Filters\SelectFilter::make('payment_method')->label('Payment')->options(Order::PAYMENT_METHODS),
                Tables\Filters\SelectFilter::make('payment_status')->options(['unpaid' => 'Unpaid', 'paid' => 'Paid']),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('confirm')->label('Confirm')->icon('heroicon-o-check')->color('info')
                        ->visible(fn (Order $o) => $o->status === 'pending')
                        ->action(fn (Order $o) => $o->update(['status' => 'confirmed'])),
                    Tables\Actions\Action::make('ship')->label('Mark shipped')->icon('heroicon-o-truck')->color('primary')
                        ->visible(fn (Order $o) => in_array($o->status, ['pending', 'confirmed']))
                        ->form([Forms\Components\TextInput::make('tracking_number')->label('Courier tracking no.')])
                        ->action(fn (Order $o, array $data) => $o->update(['status' => 'shipped', 'tracking_number' => $data['tracking_number'] ?: $o->tracking_number])),
                    Tables\Actions\Action::make('deliver')->label('Mark delivered')->icon('heroicon-o-check-badge')->color('success')
                        ->visible(fn (Order $o) => $o->status === 'shipped')
                        ->action(fn (Order $o) => $o->update(['status' => 'delivered', 'payment_status' => 'paid'])),
                    Tables\Actions\Action::make('whatsapp')->label('WhatsApp customer')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                        ->url(fn (Order $o) => static::whatsappUrl($o), shouldOpenInNewTab: true),
                    Tables\Actions\Action::make('invoice')->label('Print invoice')->icon('heroicon-o-printer')
                        ->url(fn (Order $o) => route('admin.invoice', $o), shouldOpenInNewTab: true),
                    Tables\Actions\Action::make('cancel')->label('Cancel order')->icon('heroicon-o-x-circle')->color('danger')
                        ->requiresConfirmation()->modalDescription('Items will be returned to stock.')
                        ->visible(fn (Order $o) => ! in_array($o->status, ['cancelled', 'delivered']))
                        ->action(fn (Order $o) => $o->update(['status' => 'cancelled'])),
                ]),
            ])
            ->recordUrl(fn (Order $o) => static::getUrl('edit', ['record' => $o]))
            ->paginated([25, 50, 100]);
    }

    public static function whatsappUrl(Order $o): string
    {
        $msg = "Assalam o Alaikum {$o->customer_name}, thank you for your order {$o->number} (Rs ".number_format($o->total).') at '.Settings::get('store_name').'.';

        return 'https://wa.me/'.$o->whatsappNumber().'?text='.rawurlencode($msg);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
