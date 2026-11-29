<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';
    protected static ?string $navigationGroup = 'Catalogue';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sku'];
    }

    public static function getNavigationBadge(): ?string
    {
        $low = Product::where('is_active', true)->where('stock', '<=', 2)->count();

        return $low ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Products with 2 or fewer in stock';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Group::make([
                Forms\Components\Section::make('Product')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, ?Product $record) => $record ? null : $set('slug', Str::slug($state)))
                            ->placeholder('e.g. HP Victus 15 — Core i5 12th Gen, RTX 3050, 16GB, 512GB SSD')
                            ->helperText('Tip: put the model first, then " — " and the key specs.'),
                        Forms\Components\TextInput::make('slug')
                            ->label('URL')
                            ->prefix('/product/')
                            ->unique(ignoreRecord: true)
                            ->helperText('Filled in automatically from the name.'),
                        Forms\Components\Textarea::make('short_description')->rows(2)->maxLength(500)
                            ->helperText('One or two lines shown next to the price.'),
                        Forms\Components\RichEditor::make('description')
                            ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'h2', 'h3', 'link', 'undo', 'redo']),
                    ]),

                Forms\Components\Section::make('Photos')
                    ->description('First photo is the main one. Drag to reorder. Photos are converted to fast WebP automatically.')
                    ->schema([
                        Forms\Components\FileUpload::make('images')
                            ->hiddenLabel()
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->maxFiles(10)
                            ->maxSize(8192)
                            ->disk('public')
                            ->directory('products')
                            ->imageResizeTargetWidth('1600')
                            ->imageResizeTargetHeight('1600')
                            ->imageResizeMode('contain')
                            ->panelLayout('grid')
                            ->imageEditor(),
                        Forms\Components\Toggle::make('remove_bg')
                            ->label('Remove white background from new uploads')
                            ->helperText('Turns a plain white background transparent, so the product sits cleanly on the store. Works on new photos when you save; photos already uploaded are not changed.')
                            ->default(true),
                        Forms\Components\Select::make('art')
                            ->label('Placeholder illustration (used when there is no photo)')
                            ->options(Product::ARTS)->default('laptop')->native(false),
                    ]),

                Forms\Components\Section::make('Specifications')
                    ->collapsible()
                    ->schema([
                        Forms\Components\KeyValue::make('specs')
                            ->hiddenLabel()
                            ->keyLabel('Spec')->valueLabel('Value')
                            ->addActionLabel('Add spec')
                            ->default(['Processor' => '', 'RAM' => '', 'Storage' => '', 'Display' => '', 'Graphics' => '']),
                    ]),
            ])->columnSpan(['lg' => 2]),

            Forms\Components\Group::make([
                Forms\Components\Section::make('Price')
                    ->schema([
                        Forms\Components\TextInput::make('price')
                            ->label('Selling price')->numeric()->required()->minValue(0)->prefix('Rs')->inputMode('numeric'),
                        Forms\Components\TextInput::make('compare_price')
                            ->label('Old price (optional)')->numeric()->minValue(0)->prefix('Rs')->inputMode('numeric')
                            ->helperText('If higher than the selling price, the product shows as a deal with a % off badge.')
                            ->gt('price'),
                    ]),

                Forms\Components\Section::make('Stock')
                    ->schema([
                        Forms\Components\TextInput::make('stock')->numeric()->required()->default(1)->minValue(0)->inputMode('numeric'),
                        Forms\Components\ToggleButtons::make('condition')
                            ->options(Product::CONDITIONS)->default('new')->inline()->required()
                            ->colors(['new' => 'success', 'open_box' => 'info', 'used' => 'warning']),
                        Forms\Components\TextInput::make('warranty')->placeholder('1 year official warranty'),
                        Forms\Components\TextInput::make('sku')->label('SKU / code')->unique(ignoreRecord: true),
                    ]),

                Forms\Components\Section::make('Organise')
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->relationship('category', 'name')->required()->searchable()->preload()->native(false)
                            ->createOptionForm([Forms\Components\TextInput::make('name')->required()]),
                        Forms\Components\Select::make('brand_id')
                            ->relationship('brand', 'name')->searchable()->preload()->native(false)
                            ->createOptionForm([Forms\Components\TextInput::make('name')->required()]),
                        Forms\Components\CheckboxList::make('use_tags')
                            ->label('Laptop finder: good for')
                            ->options(Product::USES)->columns(2)
                            ->helperText('Only needed for laptops / PCs.'),
                    ]),

                Forms\Components\Section::make('Visibility')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')->label('Show on website')->default(true),
                        Forms\Components\Toggle::make('is_featured')->label('Staff pick (homepage)'),
                        Forms\Components\Toggle::make('is_hero')->label('Homepage slider'),
                    ]),

                Forms\Components\Section::make('SEO')
                    ->collapsed()
                    ->schema([
                        Forms\Components\TextInput::make('meta_title')->maxLength(70),
                        Forms\Components\Textarea::make('meta_description')->rows(3)->maxLength(160),
                    ]),
            ])->columnSpan(['lg' => 1]),
        ])->columns(['default' => 1, 'lg' => 3]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('images')
                    ->label('')
                    ->disk('public')
                    ->limit(1)
                    ->square()
                    ->size(56)
                    ->defaultImageUrl(fn () => asset('img/no-photo.svg')),
                Tables\Columns\TextColumn::make('name')
                    ->searchable(['name', 'sku'])
                    ->sortable()
                    ->weight('semibold')
                    ->wrap()
                    ->lineClamp(2)
                    ->description(fn (Product $p) => 'Rs '.number_format($p->price).' · '.$p->stock.' in stock'),
                Tables\Columns\TextColumn::make('category.name')->badge()->color('gray')->sortable()->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('brand.name')->sortable()->visibleFrom('xl'),
                Tables\Columns\TextInputColumn::make('price')
                    ->type('number')->rules(['required', 'integer', 'min:0'])->sortable()->visibleFrom('md')->width('9rem'),
                Tables\Columns\TextInputColumn::make('stock')
                    ->type('number')->rules(['required', 'integer', 'min:0'])->sortable()->visibleFrom('md')->width('6rem'),
                Tables\Columns\TextColumn::make('condition')
                    ->badge()->formatStateUsing(fn ($state) => Product::CONDITIONS[$state] ?? $state)
                    ->color(fn ($state) => ['new' => 'success', 'open_box' => 'info', 'used' => 'warning'][$state] ?? 'gray')
                    ->visibleFrom('lg'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Live')->visibleFrom('sm'),
                Tables\Columns\ToggleColumn::make('is_featured')->label('Pick')->visibleFrom('xl'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')->relationship('category', 'name')->preload(),
                Tables\Filters\SelectFilter::make('brand')->relationship('brand', 'name')->searchable()->preload(),
                Tables\Filters\SelectFilter::make('condition')->options(Product::CONDITIONS),
                Tables\Filters\Filter::make('low_stock')->label('Low stock (≤ 2)')->query(fn (Builder $q) => $q->where('stock', '<=', 2)),
                Tables\Filters\Filter::make('on_sale')->label('On sale')->query(fn (Builder $q) => $q->onSale()),
                Tables\Filters\TernaryFilter::make('is_active')->label('Shown on website'),
            ])
            ->filtersFormColumns(2)
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('view')
                        ->label('View on site')->icon('heroicon-o-eye')
                        ->url(fn (Product $p) => route('product', $p), shouldOpenInNewTab: true),
                    Tables\Actions\ReplicateAction::make()
                        ->label('Duplicate')
                        ->excludeAttributes(['slug', 'sku', 'sold_count'])
                        ->beforeReplicaSaved(function (Product $replica) {
                            $replica->name .= ' (copy)';
                            $replica->is_active = false;
                            $replica->images = [];
                        })
                        ->successRedirectUrl(fn (Product $replica) => static::getUrl('edit', ['record' => $replica])),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('show')->label('Show on website')->icon('heroicon-o-eye')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => true]))->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('hide')->label('Hide from website')->icon('heroicon-o-eye-slash')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false]))->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->recordUrl(fn (Product $p) => static::getUrl('edit', ['record' => $p]))
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
