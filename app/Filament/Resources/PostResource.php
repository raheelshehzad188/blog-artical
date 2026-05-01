<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Blog';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->required()
                    ->searchable(),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Textarea::make('source_url')
                    ->label('Source URL')
                    ->rows(2)
                    ->nullable()
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? trim((string) $state) : null)
                    ->columnSpanFull(),
                FileUpload::make('featured_image')
                    ->label('Featured image')
                    ->image()
                    ->disk('public')
                    ->directory('posts/featured')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->nullable()
                    ->columnSpanFull(),
                RichEditor::make('content')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug')->searchable()->toggleable(),
                TextColumn::make('category.name')->label('Category')->sortable(),
                TextColumn::make('source_url')->label('Source')->limit(40)->copyable()->toggleable(),
                TextColumn::make('files_count')->counts('files')->label('Files'),
                TextColumn::make('questions_count')->counts('questions')->label('MCQs'),
                ImageColumn::make('featured_image_url')
                    ->label('Image')
                    ->circular()
                    ->height(48)
                    ->width(48)
                    ->checkFileExistence(false),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Action::make('recrawl')
                    ->label('Recrawl')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->visible(fn (Post $record): bool => filled($record->source_url))
                    ->requiresConfirmation()
                    ->modalHeading('Recrawl from source?')
                    ->modalDescription('Replaces content, featured image, PDF links and MCQs from the source URL.')
                    ->action(function (Post $record): void {
                        try {
                            $response = Http::timeout(300)->get(url('/scrape-post-detail'), [
                                'post_id' => $record->id,
                                'persist' => 1,
                            ]);
                            if (! $response->successful()) {
                                throw new \RuntimeException('HTTP '.$response->status());
                            }
                            $body = $response->json();
                            Notification::make()
                                ->title('Recrawl finished')
                                ->body(
                                    'Title: '.($body['title'] ?? '').' — MCQs: '.($body['questions_count'] ?? 0)
                                    .', files: '.count($body['file_urls'] ?? [])
                                )
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Recrawl failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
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
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
