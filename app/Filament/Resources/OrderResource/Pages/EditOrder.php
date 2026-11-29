<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'Order '.$this->record->number;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('whatsapp')->label('WhatsApp')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                ->url(fn () => OrderResource::whatsappUrl($this->record), shouldOpenInNewTab: true),
            Actions\Action::make('call')->label('Call')->icon('heroicon-o-phone')->color('gray')
                ->url(fn () => 'tel:'.$this->record->phone),
            Actions\Action::make('invoice')->label('Invoice')->icon('heroicon-o-printer')->color('gray')
                ->url(fn () => route('admin.invoice', $this->record), shouldOpenInNewTab: true),
        ];
    }
}
