<?php

namespace App\Filament\Resources\StaffMembers;

use App\Filament\Resources\StaffMembers\Pages\CreateStaffMember;
use App\Filament\Resources\StaffMembers\Pages\EditStaffMember;
use App\Filament\Resources\StaffMembers\Pages\ListStaffMembers;
use App\Filament\Resources\StaffMembers\Schemas\StaffMemberForm;
use App\Filament\Resources\StaffMembers\Tables\StaffMembersTable;
use App\Filament\Support\AdminOnly;
use App\Models\StaffMember;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Колектив школе за страницу „Колектив“ на сајту. Ово нису налози за панел
 * (они су у „Корисници“): овде су и људи без налога, нпр. школски одбор.
 */
class StaffMemberResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = StaffMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Школа';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Колектив';

    protected static ?string $modelLabel = 'члан колектива';

    protected static ?string $pluralModelLabel = 'колектив';

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof StaffMember ? $record->full_name : '';
    }

    public static function form(Schema $schema): Schema
    {
        return StaffMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StaffMembersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaffMembers::route('/'),
            'create' => CreateStaffMember::route('/create'),
            'edit' => EditStaffMember::route('/{record}/edit'),
        ];
    }
}
