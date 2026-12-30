<?php

namespace App\Filament\Admin\Resources\Cases\RelationManagers;

use App\Enums\CaseCategory;
use App\Enums\CounselType;
use App\Enums\EconomicCondition;
use App\Enums\Gender;
use App\Enums\PartyRole;
use App\Enums\PartyType;
use App\Enums\Representation;
use App\Filament\Admin\Support\RefSelect;
use App\Models\CaseParty;
use App\Models\CourtCase;
use App\Models\Reference\DefendantPosition;
use App\Models\Reference\EconomicStatus;
use App\Models\Reference\Nationality;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Parties of the case. Names are encrypted at rest and never leave the staff panel.
 */
class PartiesRelationManager extends RelationManager
{
    use AuthorizesThroughCase;

    protected static string $relationship = 'parties';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('cases.parties.title');
    }

    public static function role(mixed $state): ?PartyRole
    {
        return $state instanceof PartyRole ? $state : PartyRole::tryFrom((string) $state);
    }

    public static function isDefendant(Get $get): bool
    {
        return static::role($get('role'))?->isDefendant() ?? false;
    }

    /**
     * Criminal parties keep their own details (position, economic condition, counsel); the parties of civil,
     * commercial and administrative cases have a type and a representation instead.
     */
    public static function isCriminal(Get $get): bool
    {
        return static::role($get('role'))?->isCriminal() ?? true;
    }

    public static function partyType(Get $get): ?PartyType
    {
        $type = $get('party_type');

        return $type instanceof PartyType ? $type : PartyType::tryFrom((string) $type);
    }

    /**
     * A person (not a company, an organisation or an institution): gender and nationality apply.
     */
    public static function isPerson(Get $get): bool
    {
        return static::isCriminal($get) || (static::partyType($get)?->isPerson() ?? true);
    }

    protected function caseCategory(): CaseCategory
    {
        /** @var CourtCase $case */
        $case = $this->getOwnerRecord();

        return $case->type->category();
    }

    public function form(Schema $schema): Schema
    {
        $category = $this->caseCategory();
        $roles = PartyRole::forCategory($category);

        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                Select::make('role')
                    ->label(__('cases.parties.role'))
                    ->options(function (?CaseParty $record) use ($category): array {
                        $options = PartyRole::optionsFor($category);

                        // A role of another kind (an older record) stays on its own row.
                        if ($record !== null && ! isset($options[$record->role->value])) {
                            $options[$record->role->value] = $record->role->getLabel();
                        }

                        return $options;
                    })
                    ->default($roles[0]->value)
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($category): void {
                        if ($state === PartyRole::LegalEntity->value) {
                            $set('gender', Gender::LegalPerson->value);
                        }

                        if (! array_key_exists((string) $get('party_type'), PartyType::optionsForRole(PartyRole::tryFrom((string) $state), $category))) {
                            $set('party_type', static::defaultType($category, PartyRole::tryFrom((string) $state)));
                        }
                    }),
                TextInput::make('name')
                    ->label(__('cases.parties.name'))
                    ->helperText(__('cases.parties.name_help'))
                    ->required()
                    ->maxLength(255),
                ToggleButtons::make('party_type')
                    ->label(__('cases.parties.party_type'))
                    ->options(fn (Get $get): array => PartyType::optionsForRole(static::role($get('role')), $category))
                    ->default(static::defaultType($category, $roles[0]))
                    ->inline()
                    ->live()
                    ->visible(fn (Get $get): bool => ! static::isCriminal($get))
                    ->columnSpanFull(),
                Select::make('gender')
                    ->label(__('cases.parties.gender'))
                    ->options(fn (Get $get): array => static::isCriminal($get) ? Gender::options() : array_diff_key(Gender::options(), [Gender::LegalPerson->value => true]))
                    ->visible(fn (Get $get): bool => static::isPerson($get)),
                RefSelect::make('nationality_id', Nationality::class)
                    ->label(__('cases.parties.nationality'))
                    ->visible(fn (Get $get): bool => static::isPerson($get)),
                ToggleButtons::make('representation')
                    ->label(__('cases.parties.representation'))
                    ->options(Representation::options())
                    ->multiple()
                    ->inline()
                    ->visible(fn (Get $get): bool => ! static::isCriminal($get))
                    ->columnSpanFull(),
                RefSelect::make('economic_status_id', EconomicStatus::class)
                    ->label(__('cases.parties.economic_status'))
                    ->visible(fn (Get $get): bool => static::isCriminal($get) && static::role($get('role')) !== PartyRole::LegalEntity),
                Select::make('economic_condition')
                    ->label(__('cases.parties.economic_condition'))
                    ->options(EconomicCondition::options())
                    ->visible(fn (Get $get): bool => static::isCriminal($get) && static::role($get('role')) !== PartyRole::LegalEntity),
                RefSelect::make('defendant_position_id', DefendantPosition::class)
                    ->label(__('cases.parties.position'))
                    ->visible(fn (Get $get): bool => static::role($get('role')) === PartyRole::Accused),
                Select::make('counsel_type')
                    ->label(__('cases.parties.counsel_type'))
                    ->options(CounselType::options())
                    ->visible(fn (Get $get): bool => static::isDefendant($get)),
                ToggleButtons::make('counsel_at_police')
                    ->label(__('cases.parties.counsel_at_police'))
                    ->boolean(__('app.yes'), __('app.no'))
                    ->inline()
                    ->grouped()
                    ->visible(fn (Get $get): bool => static::role($get('role')) === PartyRole::Accused),
            ]);
    }

    /**
     * Parties of commercial cases are mostly companies.
     */
    public static function defaultType(CaseCategory $category, ?PartyRole $role): ?string
    {
        $types = PartyType::forRole($role, $category);

        if ($types === []) {
            return null;
        }

        return ($category === CaseCategory::Commercial && in_array(PartyType::LegalPerson, $types, true) ? PartyType::LegalPerson : $types[0])->value;
    }

    public function table(Table $table): Table
    {
        $criminal = $this->caseCategory() === CaseCategory::Criminal;

        return $table
            ->modelLabel(__('cases.parties.record'))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['nationality', 'defendantPosition'])->withCount('charges'))
            ->recordTitle(fn (CaseParty $record): string => $record->display_label)
            ->columns([
                TextColumn::make('role')->label(__('cases.parties.role'))->badge(),
                TextColumn::make('name')->label(__('cases.parties.name'))->weight('medium'),
                TextColumn::make('party_type')->label(__('cases.parties.party_type'))->placeholder('—')->visible(! $criminal),
                TextColumn::make('representation')
                    ->label(__('cases.parties.representation'))
                    ->state(fn (CaseParty $record): ?string => collect($record->representation ?? [])->map(fn (string $value): string => Representation::tryFrom($value)?->getLabel() ?? $value)->implode(', ') ?: null)
                    ->placeholder('—')
                    ->toggleable()
                    ->visible(! $criminal),
                TextColumn::make('gender')->label(__('cases.parties.gender'))->placeholder('—')->toggleable(),
                TextColumn::make('nationality_id')->label(__('cases.parties.nationality'))
                    ->formatStateUsing(fn (CaseParty $record): string => $record->nationality?->label() ?? '—')->toggleable(),
                TextColumn::make('defendant_position_id')->label(__('cases.parties.position_short'))
                    ->formatStateUsing(fn (CaseParty $record): string => $record->defendantPosition?->label() ?? '—')->toggleable()->visible($criminal),
                TextColumn::make('counsel_type')->label(__('cases.parties.counsel_type'))->toggleable()->visible($criminal),
                IconColumn::make('counsel_at_police')->label(__('cases.parties.counsel_at_police_short'))->boolean()->toggleable()->visible($criminal),
                TextColumn::make('charges_count')->label(__('cases.charges.title'))->numeric()->alignEnd()->visible($criminal),
            ])
            ->headerActions([
                CreateAction::make()->label(__('cases.parties.add'))->modalHeading(__('cases.parties.add')),
            ])
            ->recordActions([
                // The name is hidden from serialisation (so it never leaks into JSON), which also keeps it out of
                // the form data: fill it in from the record.
                EditAction::make()->mutateRecordDataUsing(fn (array $data, CaseParty $record): array => [...$data, 'name' => $record->name]),
                DeleteAction::make(),
            ])
            ->emptyStateHeading(__('cases.parties.empty'));
    }
}
