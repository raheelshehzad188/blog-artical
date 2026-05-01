<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostQuestionResource\Pages;
use App\Models\PostQuestion;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PostQuestionResource extends Resource
{
    protected static ?string $model = PostQuestion::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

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
                Textarea::make('question')
                    ->rows(3)
                    ->required()
                    ->columnSpanFull(),
                Repeater::make('options')
                    ->label('MCQ Options')
                    ->schema([
                        TextInput::make('text')
                            ->label('Option Text')
                            ->required(),
                    ])
                    ->defaultItems(2)
                    ->minItems(2)
                    ->maxItems(6)
                    ->reorderable(false)
                    ->columnSpanFull()
                    ->live(),
                Select::make('correct_option')
                    ->label('Correct Answer')
                    ->options(fn (Get $get): array => collect(self::coerceOptionsToArray($get('options')))
                        ->values()
                        ->mapWithKeys(function ($option, $index): array {
                            $text = trim((string) ($option['text'] ?? ''));
                            $label = 'Option '.($index + 1);

                            if ($text !== '') {
                                $label .= ' - '.Str::limit($text, 50);
                            }

                            return [(string) $index => $label];
                        })
                        ->all())
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('post.title')->label('Post')->searchable()->sortable(),
                TextColumn::make('question')->limit(60)->searchable(),
                TextColumn::make('options')
                    ->label('Options')
                    ->formatStateUsing(fn ($state): string => (string) count(self::coerceOptionsToArray($state))),
                TextColumn::make('correct_option')
                    ->label('Correct')
                    ->formatStateUsing(fn ($state): string => 'Option '.((int) $state + 1))
                    ->badge(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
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
            'index' => Pages\ListPostQuestions::route('/'),
            'create' => Pages\CreatePostQuestion::route('/create'),
            'edit' => Pages\EditPostQuestion::route('/{record}/edit'),
        ];
    }

    /**
     * @return list<mixed>
     */
    private static function coerceOptionsToArray(mixed $options): array
    {
        if ($options === null || $options === '') {
            return [];
        }

        if (is_array($options)) {
            return array_values($options);
        }

        if (is_string($options)) {
            $decoded = json_decode($options, true);

            return is_array($decoded) ? array_values($decoded) : [];
        }

        if ($options instanceof Collection) {
            return $options->values()->all();
        }

        return [];
    }
}
