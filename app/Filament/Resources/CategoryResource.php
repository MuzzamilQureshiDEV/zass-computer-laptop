<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?string $navigationGroup = 'Catalogue';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(100),
                Forms\Components\TextInput::make('slug')->label('URL')->prefix('/category/')->unique(ignoreRecord: true)->helperText('Leave empty to fill automatically.'),
                Forms\Components\TextInput::make('description')->maxLength(255)->columnSpanFull()
                    ->helperText('Short line shown on the large homepage tile.'),
                Forms\Components\FileUpload::make('image')->label('Tile image (optional)')->image()->disk('public')->directory('categories')
                    ->imageResizeTargetWidth('1200')->maxSize(6144),
                Forms\Components\Select::make('art')->label('Illustration if no image')->options(Product::ARTS)->native(false)->default('laptop'),
            ]),
            Forms\Components\Section::make('Homepage tile')->columns(['default' => 1, 'md' => 2])->schema([
                Forms\Components\ToggleButtons::make('tile_size')->options(['hero' => 'Large', 'wide' => 'Wide', 'normal' => 'Normal'])->inline()->default('normal'),
                Forms\Components\ToggleButtons::make('tile_style')->label('Colour')->options(['default' => 'Default', 'hot' => 'Highlighted'])->inline()->default('default'),
                Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers show first.'),
                Forms\Components\Toggle::make('show_on_home')->label('Show on homepage')->default(true)->inline(false),
                Forms\Components\Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->weight('semibold'),
                Tables\Columns\TextColumn::make('products_count')->counts('products')->label('Products')->badge(),
                Tables\Columns\TextColumn::make('tile_size')->label('Tile')->visibleFrom('md'),
                Tables\Columns\ToggleColumn::make('show_on_home')->label('Home')->visibleFrom('sm'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->actions([Tables\Actions\EditAction::make()->iconButton()])
            ->recordUrl(fn (Category $c) => static::getUrl('edit', ['record' => $c]));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
