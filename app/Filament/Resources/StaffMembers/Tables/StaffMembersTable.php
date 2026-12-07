<?php

namespace App\Filament\Resources\StaffMembers\Tables;

use App\Enums\StaffGroup;
use App\Models\StaffMember;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StaffMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderBy('department')
                ->orderBy('order')
                ->orderBy('last_name'))
            ->groups([
                Group::make('group')
                    ->label('Група')
                    ->getTitleFromRecordUsing(fn (StaffMember $record): string => $record->group->getLabel()),
            ])
            ->defaultGroup('group')
            ->columns([
                ImageColumn::make('photo')
                    ->label('')
                    ->disk('public')
                    ->circular()
                    ->imageSize(36),
                TextColumn::make('last_name')
                    ->label('Име и презиме')
                    ->formatStateUsing(fn (StaffMember $record): string => $record->full_name)
                    ->description(fn (StaffMember $record): ?string => $record->title)
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                TextColumn::make('department')
                    ->label('Стручно веће')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('order')
                    ->label('Редослед')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')
                    ->label('На сајту'),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->label('Група')
                    ->options(StaffGroup::class),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Колектив је празан')
            ->emptyStateDescription('Додајте наставнике, администрацију, помоћно особље и чланове школског одбора.');
    }
}
