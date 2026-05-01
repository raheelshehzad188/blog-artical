<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SiteSettingResource\Pages;
use App\Models\Post;
use App\Models\SiteSetting;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteSettingResource extends Resource
{
    protected static ?string $model = SiteSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Settings';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('site_name')->required(),
                TextInput::make('logo_url')->label('Logo URL')->url()->nullable(),
                ColorPicker::make('primary_color')->required(),
                ColorPicker::make('accent_color')->required(),
                ColorPicker::make('text_color')->required(),
                ColorPicker::make('background_color')->required(),
                TextInput::make('last_processed_category_id')
                    ->label('Last Processed Category ID')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                Section::make('Post detail scrape queue')
                    ->description('Pointer: next queued post has id greater than this. Below shows the last successful `/scrape-post-detail` run and which post will run next.')
                    ->schema([
                        TextInput::make('last_processed_post_id')
                            ->label('Detail queue pointer (post id)')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->helperText('After each queued scrape this advances. Set to 0 to start from the first post again.'),
                        Placeholder::make('detail_scrape_next')
                            ->label('Next post in queue')
                            ->content(function (?SiteSetting $record): string {
                                if (! $record) {
                                    return '—';
                                }
                                $q = Post::query()
                                    ->whereNotNull('source_url')
                                    ->where('source_url', '!=', '');
                                $next = (clone $q)
                                    ->where('id', '>', (int) ($record->last_processed_post_id ?? 0))
                                    ->orderBy('id')
                                    ->first();
                                if (! $next) {
                                    $next = (clone $q)->orderBy('id')->first();
                                }
                                if (! $next) {
                                    return 'No posts with source_url.';
                                }

                                return '#'.$next->id.' — '.$next->title;
                            }),
                        TextInput::make('detail_scrape_last_post_id')
                            ->label('Last scrape — Post ID')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('detail_scrape_last_title')
                            ->label('Last scrape — Title (from page)')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('detail_scrape_last_slug')
                            ->label('Last scrape — Slug')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('detail_scrape_last_source_url')
                            ->label('Last scrape — Source URL')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        TextInput::make('detail_scrape_last_at')
                            ->label('Last scrape — At')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(function ($state): string {
                                if (blank($state)) {
                                    return '—';
                                }

                                return $state instanceof \DateTimeInterface
                                    ? $state->format('Y-m-d H:i:s')
                                    : (string) $state;
                            }),
                    ])
                    ->columns(2)
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('site_name')->searchable(),
                TextColumn::make('primary_color'),
                TextColumn::make('accent_color'),
                TextColumn::make('last_processed_category_id')->label('Last Category ID'),
                TextColumn::make('last_processed_post_id')->label('Post queue ptr'),
                TextColumn::make('detail_scrape_last_post_id')->label('Last detail id'),
                TextColumn::make('detail_scrape_last_title')->label('Last detail title')->limit(35),
                TextColumn::make('detail_scrape_last_at')->label('Last detail at')->dateTime()->toggleable(),
                TextColumn::make('updated_at')->dateTime(),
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
            'index' => Pages\ListSiteSettings::route('/'),
            'create' => Pages\CreateSiteSetting::route('/create'),
            'edit' => Pages\EditSiteSetting::route('/{record}/edit'),
        ];
    }
}
