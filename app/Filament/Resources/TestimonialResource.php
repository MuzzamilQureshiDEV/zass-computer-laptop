<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;
    protected static ?string $navigationIcon = 'heroicon-o-star';
    protected static ?string $navigationGroup = 'Website';
    protected static ?string $navigationLabel = 'Reviews';
    protected static ?string $modelLabel = 'review';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Forms\Components\TextInput::make('name')->required(),
                Forms\Components\TextInput::make('city'),
                Forms\Components\Textarea::make('text')->label('Review')->required()->rows(4)->columnSpanFull(),
                Forms\Components\Select::make('rating')->options([5 => '5 stars', 4 => '4 stars'])->default(5)->native(false),
                Forms\Components\Toggle::make('is_active')->label('Show on homepage')->default(true)->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')->weight('semibold')->description(fn (Testimonial $t) => Str::limit($t->text, 70)),
                Tables\Columns\TextColumn::make('city')->visibleFrom('md'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Live'),
            ])
            ->actions([Tables\Actions\EditAction::make()->iconButton(), Tables\Actions\DeleteAction::make()->iconButton()])
            ->recordUrl(fn (Testimonial $t) => static::getUrl('edit', ['record' => $t]));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}
