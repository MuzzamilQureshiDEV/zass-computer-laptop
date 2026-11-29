<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Website';
    protected static ?string $navigationLabel = 'Info pages';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\TextInput::make('title')->required(),
                Forms\Components\TextInput::make('slug')->label('URL')->prefix('/page/')->unique(ignoreRecord: true),
                Forms\Components\RichEditor::make('content')->columnSpanFull(),
                Forms\Components\Toggle::make('show_in_footer')->default(true),
                Forms\Components\Toggle::make('is_active')->label('Published')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->weight('semibold')->description(fn (Page $p) => '/page/'.$p->slug),
                Tables\Columns\ToggleColumn::make('show_in_footer')->label('Footer')->visibleFrom('sm'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Live'),
            ])
            ->actions([Tables\Actions\EditAction::make()->iconButton()])
            ->recordUrl(fn (Page $p) => static::getUrl('edit', ['record' => $p]));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
