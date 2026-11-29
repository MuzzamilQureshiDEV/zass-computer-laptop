<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InquiryResource\Pages;
use App\Models\Inquiry;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Messages from the Visit store page form. Read-only: reply on WhatsApp, then tick Handled. */
class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationLabel = 'Enquiries';
    protected static ?string $modelLabel = 'enquiry';
    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $new = Inquiry::where('is_handled', false)->count();

        return $new ?: null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')->weight('semibold')->searchable()
                    ->description(fn (Inquiry $i) => $i->phone),
                Tables\Columns\TextColumn::make('topic')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('message')->limit(70)->wrap()->searchable()
                    ->description(fn (Inquiry $i) => $i->laptop ? 'Laptop: '.$i->laptop : null),
                Tables\Columns\IconColumn::make('notified_via')->label('On WhatsApp')->boolean()
                    ->state(fn (Inquiry $i) => (bool) $i->notified_via)
                    ->tooltip(fn (Inquiry $i) => $i->notified_via ? 'Sent to the shop WhatsApp' : 'Not sent automatically — the customer was offered WhatsApp instead')
                    ->visibleFrom('md'),
                Tables\Columns\ToggleColumn::make('is_handled')->label('Handled'),
                Tables\Columns\TextColumn::make('created_at')->label('Received')->since()->sortable()->visibleFrom('md'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_handled')->label('Handled'),
            ])
            ->actions([
                Tables\Actions\Action::make('reply')->label('Reply')->icon('heroicon-o-chat-bubble-oval-left')
                    ->color('success')->url(fn (Inquiry $i) => $i->reply_url, shouldOpenInNewTab: true),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListInquiries::route('/')];
    }
}
