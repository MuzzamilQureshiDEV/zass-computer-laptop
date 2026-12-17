<?php

namespace App\Filament\Pages;

use App\Support\Catalog;
use App\Support\Settings;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class StoreSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Website';
    protected static ?string $navigationLabel = 'Store settings';
    protected static ?string $title = 'Store settings';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.store-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(Settings::all());
    }

    public function form(Form $form): Form
    {
        $two = ['default' => 1, 'md' => 2];

        return $form->statePath('data')->schema([
            Forms\Components\Tabs::make()->persistTabInQueryString()->tabs([
                Forms\Components\Tabs\Tab::make('Contact')->icon('heroicon-o-phone')->columns($two)->schema([
                    Forms\Components\TextInput::make('store_name')->required(),
                    Forms\Components\TextInput::make('tagline'),
                    Forms\Components\TextInput::make('phone')->tel()->required(),
                    Forms\Components\TextInput::make('whatsapp')->label('WhatsApp number')->required()
                        ->helperText('International format without + or spaces, e.g. 923001234567'),
                    Forms\Components\TextInput::make('email')->email(),
                    Forms\Components\TextInput::make('hours')->label('Opening hours (short text for the top bar)'),
                    Forms\Components\TextInput::make('opens')->label('Opens at')->type('time')->helperText('Used for the live "Open now" badge on the Visit store page.'),
                    Forms\Components\TextInput::make('closes')->label('Closes at')->type('time'),
                    Forms\Components\Select::make('closed_on')->label('Closed on')->native(false)
                        ->options(['' => 'Open every day'] + collect(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])->mapWithKeys(fn ($d) => [$d => $d])->all()),
                    Forms\Components\TextInput::make('map_url')->label('Google Maps link')->url()
                        ->helperText('Paste the Share link of your shop from Google Maps. Leave blank to search the address.'),
                    Forms\Components\TextInput::make('map_pin')->label('Shop map pin (latitude, longitude)')
                        ->placeholder('24.851054, 67.008026')
                        ->regex('/^\s*-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$/')
                        ->helperText('In Google Maps, right-click your shop and click the numbers at the top to copy them, then paste here. Puts the pin on the Visit store map.'),
                    Forms\Components\Textarea::make('address')->rows(2)->columnSpanFull(),
                ]),
                Forms\Components\Tabs\Tab::make('Delivery & payment')->icon('heroicon-o-truck')->columns($two)->schema([
                    Forms\Components\TextInput::make('delivery_fee')->label('Delivery charge')->numeric()->prefix('Rs')->required(),
                    Forms\Components\TextInput::make('free_delivery_over')->label('Free delivery on orders over')->numeric()->prefix('Rs')
                        ->helperText('Set 0 to never give free delivery.'),
                    Forms\Components\Fieldset::make('Bank transfer details (shown to customers)')->columns($two)->schema([
                        Forms\Components\TextInput::make('bank_name'),
                        Forms\Components\TextInput::make('bank_account_title')->label('Account title'),
                        Forms\Components\TextInput::make('bank_account_number')->label('Account number'),
                        Forms\Components\TextInput::make('bank_iban')->label('IBAN'),
                    ]),
                ]),
                Forms\Components\Tabs\Tab::make('Homepage')->icon('heroicon-o-home')->columns($two)->schema([
                    Forms\Components\TextInput::make('announcement')->label('Top announcement bar')->columnSpanFull(),
                    Forms\Components\DateTimePicker::make('deals_end_at')->label('Flash deals countdown ends at')->native(false)->seconds(false)
                        ->helperText('Leave empty to reset the countdown every midnight.'),
                    Forms\Components\TextInput::make('rating_text')->label('Rating line in hero'),
                ]),
                Forms\Components\Tabs\Tab::make('Social')->icon('heroicon-o-share')->columns($two)->schema([
                    Forms\Components\TextInput::make('facebook')->url()->prefixIcon('heroicon-o-link'),
                    Forms\Components\TextInput::make('instagram')->url()->prefixIcon('heroicon-o-link'),
                    Forms\Components\TextInput::make('tiktok')->url()->prefixIcon('heroicon-o-link'),
                    Forms\Components\TextInput::make('youtube')->url()->prefixIcon('heroicon-o-link'),
                ]),
                Forms\Components\Tabs\Tab::make('Google & SEO')->icon('heroicon-o-magnifying-glass')->schema([
                    Forms\Components\TextInput::make('google_verification')->label('Google Search Console code')
                        ->helperText('Search Console → Add property → HTML tag. Paste only the code inside content="…".')
                        ->dehydrateStateUsing(fn ($state) => $state ? (preg_match('/content="([^"]+)"/', $state, $m) ? $m[1] : trim($state)) : null),
                    Forms\Components\TextInput::make('bing_verification')->label('Bing Webmaster code')
                        ->helperText('Optional. Bing Webmaster Tools → HTML meta tag. Paste only the content code.')
                        ->dehydrateStateUsing(fn ($state) => $state ? (preg_match('/content="([^"]+)"/', $state, $m) ? $m[1] : trim($state)) : null),
                ]),
            ]),
        ]);
    }

    public function save(): void
    {
        Settings::put($this->form->getState());
        Catalog::flush();
        Notification::make()->title('Settings saved')->success()->send();
    }
}
