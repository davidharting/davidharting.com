<?php

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Creators\CreatorResource;
use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Media\Pages\ViewMedia;
use App\Filament\Resources\Media\RelationManagers\EventsRelationManager;
use App\Models\Media;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|UnitEnum|null $navigationGroup = 'Media Library';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('media_type_id')
                    ->relationship('mediaType')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name->getLabel())
                    ->required(),
                TextInput::make('year')
                    ->numeric(),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Textarea::make('note')
                    ->columnSpanFull(),
                Select::make('creator_id')
                    ->relationship(name: 'creator', titleAttribute: 'name')
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')
                            ->required(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('mediaType.name')
                    ->label('Media Type'),
                TextEntry::make('year'),
                TextEntry::make('title'),
                TextEntry::make('creator.name')
                    ->label('Creator')
                    ->url(fn ($record) => $record->creator ? CreatorResource::getUrl('view', ['record' => $record->creator]) : null),
                TextEntry::make('shortlisted_at')
                    ->label('Shortlisted')
                    ->date()
                    ->placeholder('Not shortlisted'),
                TextEntry::make('note')
                    ->columnSpanFull(),
            ]);
    }

    /**
     * The admin media table, with a shortlist star column, a shortlisted filter and a shortlist toggle per row.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mediaType.name')
                    ->sortable(),
                TextColumn::make('year')
                    ->numeric(thousandsSeparator: false)
                    ->sortable(),
                TextColumn::make('title')
                    ->searchable(),
                IconColumn::make('shortlisted_at')
                    ->label('Shortlisted')
                    ->state(fn (Media $record): bool => $record->isShortlisted())
                    ->boolean()
                    ->trueIcon(Heroicon::Star)
                    ->falseIcon(false)
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('shortlisted_at')
                    ->label('Shortlisted')
                    ->trueLabel('Shortlisted')
                    ->falseLabel('Not shortlisted')
                    ->nullable(),
            ])
            ->recordActions([
                static::shortlistAction()
                    ->iconButton()
                    ->tooltip(fn (Media $record): string => static::shortlistActionLabel($record)),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Toggles a media item on or off the shortlist; shared by the table rows and the view page header.
     */
    public static function shortlistAction(): Action
    {
        return Action::make('toggleShortlist')
            ->label(fn (Media $record): string => static::shortlistActionLabel($record))
            ->icon(fn (Media $record): Heroicon => $record->isShortlisted() ? Heroicon::Star : Heroicon::OutlinedStar)
            ->color(fn (Media $record): string => $record->isShortlisted() ? 'warning' : 'gray')
            ->authorize('update')
            ->successNotificationTitle(fn (Media $record): string => $record->isShortlisted() ? 'Added to shortlist' : 'Removed from shortlist')
            ->action(function (Media $record, Action $action): void {
                $record->isShortlisted() ? $record->unshortlist() : $record->shortlist();
                $action->success();
            });
    }

    private static function shortlistActionLabel(Media $record): string
    {
        return $record->isShortlisted() ? 'Remove from shortlist' : 'Add to shortlist';
    }

    public static function getRelations(): array
    {
        return [
            EventsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'create' => CreateMedia::route('/create'),
            'view' => ViewMedia::route('/{record}'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }
}
