<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostFileResource\Pages;
use App\Models\PostFile;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PostFileResource extends Resource
{
    protected static ?string $model = PostFile::class;

    protected static ?string $navigationIcon = 'heroicon-o-paper-clip';
    protected static ?string $navigationGroup = 'Blog';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('post_id')
                    ->label('Post')
                    ->relationship('post', 'title')
                    ->required()
                    ->searchable(),
                TextInput::make('file_url')
                    ->label('File URL')
                    ->url()
                    ->required(),
                Select::make('file_type')
                    ->options([
                        'pdf' => 'PDF',
                        'doc' => 'DOC',
                    ])
                    ->required()
                    ->default('pdf'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('post.title')->label('Post')->searchable()->sortable(),
                TextColumn::make('file_type')->badge()->sortable(),
                TextColumn::make('file_url')->limit(45)->copyable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                \Filament\Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                \Filament\Tables\Actions\BulkActionGroup::make([
                    \Filament\Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPostFiles::route('/'),
            'create' => Pages\CreatePostFile::route('/create'),
            'edit' => Pages\EditPostFile::route('/{record}/edit'),
        ];
    }
}
