<?php

namespace App\Filament\Resources\StaffMembers\Schemas;

use App\Enums\StaffGroup;
use App\Filament\Support\Fields;
use App\Models\StaffMember;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class StaffMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Члан колектива')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextInput::make('first_name')
                            ->label('Име')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('last_name')
                            ->label('Презиме')
                            ->required()
                            ->maxLength(100),
                        ToggleButtons::make('group')
                            ->label('Група на сајту')
                            ->options(StaffGroup::class)
                            ->default(StaffGroup::Nastavnici)
                            ->inline()
                            ->required()
                            ->live()
                            ->columnSpanFull(),
                        TextInput::make('title')
                            ->label('Звање или функција')
                            ->placeholder('нпр. професор математике, секретар, домар')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('department')
                            ->label('Стручно веће')
                            ->helperText('Наставници се на сајту групишу по овом пољу, нпр. „Математика“.')
                            ->datalist(fn (): array => StaffMember::query()
                                ->whereNotNull('department')
                                ->distinct()
                                ->orderBy('department')
                                ->pluck('department')
                                ->all())
                            ->maxLength(255)
                            ->required(fn (Get $get): bool => self::isTeacher($get('group')))
                            ->visible(fn (Get $get): bool => self::isTeacher($get('group'))),
                        Select::make('subjects')
                            ->label('Предмети које предаје')
                            ->relationship('subjects', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->visible(fn (Get $get): bool => self::isTeacher($get('group'))),
                    ]),

                Section::make('Приказ на сајту')
                    ->columnSpan(1)
                    ->schema([
                        Fields::image('photo', 'kolektiv', 'Фотографија'),
                        TextInput::make('order')
                            ->label('Редослед у групи')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Мањи број иде први (нпр. директорка 1). Са истим бројем се ређају по азбуци.'),
                        Toggle::make('is_active')
                            ->label('Видљиво на сајту')
                            ->default(true),
                    ]),
            ]);
    }

    public static function isTeacher(mixed $state): bool
    {
        $state = $state instanceof StaffGroup ? $state : StaffGroup::tryFrom((string) $state);

        return $state === StaffGroup::Nastavnici;
    }
}
