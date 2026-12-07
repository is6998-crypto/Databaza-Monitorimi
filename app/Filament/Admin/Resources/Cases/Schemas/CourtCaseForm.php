<?php

namespace App\Filament\Admin\Resources\Cases\Schemas;

use App\Enums\AdministrativeDecision;
use App\Enums\AdministrativeRemedy;
use App\Enums\CaseCategory;
use App\Enums\CasePriority;
use App\Enums\CaseType;
use App\Enums\CivilLiability;
use App\Enums\TrialBench;
use App\Filament\Admin\Resources\Cases\CourtCaseResource;
use App\Filament\Admin\Resources\Cases\Pages\KnowsCaseCategory;
use App\Filament\Admin\Support\RefSelect;
use App\Models\CourtCase;
use App\Models\Reference\Court;
use App\Models\Reference\CourtBranch;
use App\Models\Reference\Department;
use App\Models\Reference\DisputeType;
use App\Models\Reference\Division;
use App\Models\Reference\Institution;
use App\Models\Reference\Judge;
use App\Models\Reference\Monitor;
use App\Models\Reference\ProsecutionOffice;
use App\Models\Reference\Prosecutor;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class CourtCaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                static::classification(),
                static::numbers(),
                static::procedure(),
                static::assignment(),
                static::administrativeDetails(),
                static::civilDetails(),
            ]);
    }

    /**
     * The kind of case the form is for: the one chosen when registering it (or of the case being edited),
     * else the one its type belongs to.
     */
    public static function category(Get $get, mixed $livewire = null): ?CaseCategory
    {
        return static::pageCategory($livewire) ?? CaseType::fromValue($get('type'))?->category();
    }

    public static function pageCategory(mixed $livewire): ?CaseCategory
    {
        return $livewire instanceof KnowsCaseCategory ? $livewire->caseCategory() : null;
    }

    public static function isCriminal(Get $get, mixed $livewire = null): bool
    {
        return static::category($get, $livewire) === CaseCategory::Criminal;
    }

    protected static function classification(): Section
    {
        return Section::make(__('cases.sections.classification'))
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                // Only the types of the chosen kind of case; hidden (and set on save) when the kind has just one.
                Select::make('type')
                    ->label(fn (mixed $livewire): string => static::pageCategory($livewire) === CaseCategory::Criminal ? __('cases.fields.criminal_type') : __('cases.fields.type'))
                    ->options(fn (mixed $livewire): array => static::pageCategory($livewire)?->typeOptions() ?? CaseType::options())
                    ->required()
                    ->live()
                    ->visible(fn (mixed $livewire): bool => static::pageCategory($livewire)?->onlyType() === null),
                // Only the courts, departments and divisions that hear this kind of case are offered (and accepted).
                RefSelect::make('court_id', Court::class, fn (Builder $query, Get $get, Select $component) => static::scopeCourts($query, static::category($get, $component->getLivewire())))
                    ->label(__('cases.fields.court'))
                    ->required()
                    ->live()
                    ->rules([static::fitsCategoryRule('court_id', fn (int $id, CaseCategory $category, Get $get): bool => $category->hearsAt(Court::query()->where('is_active', true)->find($id)?->level), 'cases.classification.court_mismatch')])
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $set('court_branch_id', null);
                        static::resetDepartment($get, $set);
                    }),
                RefSelect::make('court_branch_id', CourtBranch::class, fn (Builder $query, Get $get) => $query->where('court_id', $get('court_id')))
                    ->label(__('cases.fields.court_branch'))
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => static::resetDepartment($get, $set))
                    ->visible(fn (Get $get): bool => filled($get('court_id')) && CourtBranch::query()->where('court_id', $get('court_id'))->exists()),
                // The departments of the chosen court (or branch) that hear this kind of case; hidden when there are none.
                RefSelect::make('department_id', Department::class, fn (Builder $query, Get $get, Select $component) => static::scopeDepartments($query, $get, static::category($get, $component->getLivewire())))
                    ->label(__('cases.fields.department'))
                    ->live()
                    ->rules([static::fitsCategoryRule('department_id', fn (int $id, CaseCategory $category, Get $get): bool => static::scopeDepartments(Department::query()->where('is_active', true)->whereKey($id), $get, $category)->exists(), 'cases.classification.department_mismatch')])
                    ->afterStateUpdated(fn (Set $set) => $set('division_id', null))
                    ->visible(fn (Get $get, mixed $livewire): bool => filled($get('department_id')) || static::scopeDepartments(Department::query()->where('is_active', true), $get, static::category($get, $livewire))->exists()),
                RefSelect::make('division_id', Division::class, fn (Builder $query, Get $get, Select $component) => static::scopeDivisions($query, $get, static::category($get, $component->getLivewire())))
                    ->label(__('cases.fields.division'))
                    ->rules([static::fitsCategoryRule('division_id', fn (int $id, CaseCategory $category, Get $get): bool => static::scopeDivisions(Division::query()->where('is_active', true)->whereKey($id), $get, $category)->exists(), 'cases.classification.division_mismatch')])
                    ->visible(fn (Get $get, mixed $livewire): bool => filled($get('division_id')) || static::scopeDivisions(Division::query()->where('is_active', true), $get, static::category($get, $livewire))->exists()),
                RefSelect::make('judge_id', Judge::class, fn (Builder $query, Get $get) => $query->when($get('court_id'), fn (Builder $query, $id) => $query->where('court_id', $id)))
                    ->label(__('cases.fields.judge')),
                RefSelect::make('prosecution_office_id', ProsecutionOffice::class)
                    ->label(__('cases.fields.prosecution_office'))
                    ->live()
                    ->visible(fn (Get $get, mixed $livewire): bool => static::isCriminal($get, $livewire)),
                RefSelect::make('prosecutor_id', Prosecutor::class, fn (Builder $query, Get $get) => $query->when($get('prosecution_office_id'), fn (Builder $query, $id) => $query->where('prosecution_office_id', $id)))
                    ->label(__('cases.fields.prosecutor'))
                    ->visible(fn (Get $get, mixed $livewire): bool => static::isCriminal($get, $livewire)),
            ]);
    }

    /**
     * Courts at the levels that hear the kind of case (CaseCategory::courtLevels()).
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public static function scopeCourts(Builder $query, ?CaseCategory $category): Builder
    {
        return $category === null ? $query : $query->whereIn('level', $category->courtLevelValues());
    }

    /**
     * Departments of the chosen court (or branch) that hear the kind of case.
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public static function scopeDepartments(Builder $query, Get $get, ?CaseCategory $category): Builder
    {
        $query->when(Department::idsAvailableIn($get('court_id'), $get('court_branch_id')), fn (Builder $query, array $ids) => $query->whereKey($ids));

        return Department::hearingCategory($query, $category);
    }

    /**
     * Divisions of the chosen department (or of none) that hear the kind of case.
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public static function scopeDivisions(Builder $query, Get $get, ?CaseCategory $category): Builder
    {
        $query->when($get('department_id'), fn (Builder $query, $id) => $query->where(fn (Builder $query) => $query->where('department_id', $id)->orWhereNull('department_id')));

        return Division::hearingCategory($query, $category);
    }

    /**
     * A validation rule: the chosen court, department or division must hear this kind of case. A value the case
     * already had is accepted (older and imported cases), so only a new choice is checked.
     *
     * @param  Closure(int, CaseCategory, Get): bool  $fits
     */
    protected static function fitsCategoryRule(string $field, Closure $fits, string $message): Closure
    {
        return fn (Get $get, mixed $livewire, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $livewire, $record, $field, $fits, $message): void {
            $category = static::category($get, $livewire);

            if ($category === null || blank($value) || ! is_numeric($value) || ($record !== null && (string) $record->getAttribute($field) === (string) $value)) {
                return;
            }

            if (! $fits((int) $value, $category, $get)) {
                $fail(__($message, ['category' => mb_strtolower($category->getLabel())]));
            }
        };
    }

    /**
     * Clears the department (and its division) when the newly chosen court or branch does not have it.
     */
    protected static function resetDepartment(Get $get, Set $set): void
    {
        $allowed = Department::idsAvailableIn($get('court_id'), $get('court_branch_id'));

        if ($allowed !== null && filled($get('department_id')) && ! in_array((int) $get('department_id'), $allowed, true)) {
            $set('department_id', null);
            $set('division_id', null);
        }
    }

    protected static function numbers(): Section
    {
        return Section::make(__('cases.sections.numbers'))
            ->columns(['default' => 1, 'md' => 3])
            ->schema([
                TextInput::make('court_case_number')
                    ->label(__('cases.fields.court_case_number'))
                    ->maxLength(64)
                    ->live(onBlur: true),
                TextInput::make('indictment_number')
                    ->label(__('cases.fields.indictment_number'))
                    ->maxLength(64)
                    ->visible(fn (Get $get, mixed $livewire): bool => static::isCriminal($get, $livewire)),
                TextInput::make('police_case_number')
                    ->label(__('cases.fields.police_case_number'))
                    ->maxLength(64)
                    ->visible(fn (Get $get, mixed $livewire): bool => static::isCriminal($get, $livewire)),
                Callout::make(__('cases.duplicate.heading'))
                    ->description(__('cases.duplicate.description'))
                    ->warning()
                    ->columnSpanFull()
                    ->visible(fn (Get $get, ?CourtCase $record): bool => static::duplicate($get, $record) !== null)
                    ->actions([
                        Action::make('openDuplicate')
                            ->label(__('cases.duplicate.open'))
                            ->url(fn (Get $get, ?CourtCase $record): ?string => ($duplicate = static::duplicate($get, $record)) ? CourtCaseResource::getUrl('view', ['record' => $duplicate]) : null)
                            ->openUrlInNewTab(),
                    ]),
            ]);
    }

    /**
     * Existing case with the same number in the same court (warning only, never blocking).
     */
    public static function duplicate(Get $get, ?CourtCase $record): ?CourtCase
    {
        $number = trim((string) $get('court_case_number'));
        $courtId = $get('court_id');

        if ($number === '' || blank($courtId)) {
            return null;
        }

        $user = auth()->user();
        $query = CourtCase::duplicatesOf((int) $courtId, $number, $record?->getKey());

        if ($user instanceof User) {
            $query->visibleTo($user);
        }

        return $query->first();
    }

    /**
     * Facts that decide which legal time limit applies to a phase (criminal cases, config/deadlines.php).
     */
    protected static function procedure(): Section
    {
        return Section::make(__('cases.sections.procedure'))
            ->description(__('cases.help.procedure'))
            ->visible(fn (Get $get, mixed $livewire): bool => static::isCriminal($get, $livewire))
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                ToggleButtons::make('in_detention')
                    ->label(__('cases.fields.in_detention'))
                    ->helperText(__('cases.help.in_detention'))
                    ->boolean(__('app.yes'), __('app.no'))
                    ->inline()
                    ->grouped(),
                ToggleButtons::make('trial_bench')
                    ->label(__('cases.fields.trial_bench'))
                    ->helperText(__('cases.help.trial_bench'))
                    ->options(TrialBench::options())
                    ->inline()
                    ->grouped(),
                ToggleButtons::make('investigation_extended')
                    ->label(__('cases.fields.investigation_extended'))
                    ->helperText(__('cases.help.investigation_extended'))
                    ->boolean(__('app.yes'), __('app.no'))
                    ->default(false)
                    ->inline()
                    ->grouped(),
                ToggleButtons::make('is_complex')
                    ->label(__('cases.fields.is_complex'))
                    ->helperText(__('cases.help.is_complex'))
                    ->boolean(__('app.yes'), __('app.no'))
                    ->default(false)
                    ->inline()
                    ->grouped(),
            ]);
    }

    protected static function assignment(): Section
    {
        return Section::make(__('cases.sections.assignment'))
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                Select::make('assigned_monitor_id')
                    ->label(__('cases.fields.assigned_monitor'))
                    ->options(fn (): array => Monitor::selectOptions())
                    ->searchable()
                    ->default(fn (): ?int => auth()->user() instanceof User ? auth()->user()->monitor?->id : null)
                    ->disabled(fn (): bool => ! Gate::allows('assignMonitor', CourtCase::class))
                    ->dehydrated(),
                // Set by editors; for everyone else it is shown but not saved (a disabled field is not dehydrated).
                ToggleButtons::make('priority')
                    ->label(__('cases.fields.priority'))
                    ->helperText(__('cases.help.priority'))
                    ->options(CasePriority::options())
                    ->colors([CasePriority::High->value => 'primary', CasePriority::Normal->value => 'gray', CasePriority::Low->value => 'gray'])
                    ->icons([CasePriority::High->value => CasePriority::High->getIcon(), CasePriority::Normal->value => CasePriority::Normal->getIcon(), CasePriority::Low->value => CasePriority::Low->getIcon()])
                    ->default(CasePriority::Normal->value)
                    ->inline()
                    ->grouped()
                    ->live()
                    ->disabled(fn (): bool => ! Gate::allows('prioritize', CourtCase::class)),
                Textarea::make('priority_note')
                    ->label(__('cases.fields.priority_note'))
                    ->placeholder(__('cases.help.priority_note'))
                    ->rows(2)
                    ->maxLength(500)
                    ->visible(fn (Get $get): bool => static::priority($get) !== CasePriority::Normal)
                    ->disabled(fn (): bool => ! Gate::allows('prioritize', CourtCase::class))
                    ->columnSpanFull(),
                Textarea::make('summary')
                    ->label(__('cases.fields.summary'))
                    ->helperText(__('cases.help.summary'))
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function priority(Get $get): CasePriority
    {
        $priority = $get('priority');

        return $priority instanceof CasePriority ? $priority : (CasePriority::tryFrom((string) $priority) ?? CasePriority::Normal);
    }

    protected static function administrativeDetails(): Section
    {
        $silent = fn (Get $get): bool => $get('first_instance_decision') === AdministrativeDecision::NoDecision->value;
        $remedy = fn (Get $get): ?AdministrativeRemedy => AdministrativeRemedy::tryFrom((string) $get('legal_remedy'));

        return Section::make(__('cases.sections.administrative'))
            ->relationship('administrativeDetails')
            ->visible(fn (Get $get, mixed $livewire): bool => static::category($get, $livewire) === CaseCategory::Administrative)
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                RefSelect::make('institution_id', Institution::class)
                    ->label(__('cases.admin.institution'))
                    ->helperText(__('cases.admin.institution_help'))
                    ->createOptionForm(fn (): ?array => Gate::allows('create', Institution::class) ? [
                        TextInput::make('name_sq')->label(__('reference.fields.name_sq'))->required()->maxLength(255),
                        TextInput::make('name_en')->label(__('reference.fields.name_en'))->maxLength(255),
                        TextInput::make('name_sr')->label(__('reference.fields.name_sr'))->maxLength(255),
                    ] : null)
                    ->createOptionUsing(function (array $data): int {
                        Gate::authorize('create', Institution::class);

                        return (int) Institution::query()->create([...$data, 'is_active' => true])->getKey();
                    })
                    ->columnSpanFull(),
                // The procedure before the administration happens once, before the lawsuit; the court procedure is in the stages.
                Fieldset::make(__('cases.admin.procedure'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Text::make(__('cases.admin.procedure_help'))->color('gray')->columnSpanFull(),
                        Select::make('first_instance_decision')
                            ->label(__('cases.admin.first_instance_decision'))
                            ->options(AdministrativeDecision::firstInstanceOptions())
                            ->live()
                            ->columnSpanFull(),
                        DatePicker::make('first_instance_decision_date')->label(__('cases.admin.first_instance_decision_date'))->hidden($silent),
                        ToggleButtons::make('decision_reasoned')->label(__('cases.admin.decision_reasoned'))->boolean(__('app.yes'), __('app.no'))->inline()->grouped()->hidden($silent),
                        DatePicker::make('decision_received_date')->label(__('cases.admin.decision_received_date'))->afterOrEqual('first_instance_decision_date')->hidden($silent),
                        ToggleButtons::make('legal_remedy')
                            ->label(__('cases.admin.legal_remedy'))
                            ->helperText(__('cases.admin.legal_remedy_help'))
                            ->options(AdministrativeRemedy::options())
                            ->inline()
                            ->live()
                            ->columnSpanFull(),
                        DatePicker::make('legal_remedy_date')
                            ->label(__('cases.admin.legal_remedy_date'))
                            ->afterOrEqual('first_instance_decision_date')
                            ->visible(fn (Get $get): bool => in_array($remedy($get), [AdministrativeRemedy::Appeal, AdministrativeRemedy::Objection], true)),
                        Select::make('second_instance_outcome')
                            ->label(__('cases.admin.second_instance_outcome'))
                            ->options(AdministrativeDecision::options())
                            ->visible(fn (Get $get): bool => $remedy($get) !== AdministrativeRemedy::None),
                        DatePicker::make('second_instance_decision_date')
                            ->label(__('cases.admin.second_instance_decision_date'))
                            ->afterOrEqual('legal_remedy_date')
                            ->visible(fn (Get $get): bool => $remedy($get) !== AdministrativeRemedy::None),
                    ]),
            ]);
    }

    protected static function civilDetails(): Section
    {
        // Civil and commercial cases share the civil details table; each kind has its own dispute types.
        return Section::make(fn (Get $get, mixed $livewire): string => static::category($get, $livewire) === CaseCategory::Commercial ? __('cases.sections.commercial') : __('cases.sections.civil'))
            ->relationship('civilDetails')
            ->visible(fn (Get $get, mixed $livewire): bool => in_array(static::category($get, $livewire), [CaseCategory::Civil, CaseCategory::Commercial], true))
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                RefSelect::make('dispute_type_id', DisputeType::class, fn (Builder $query, Get $get, Select $component) => DisputeType::hearingCategory($query, static::pageCategory($component->getLivewire())))
                    ->label(__('cases.civil.dispute_type'))
                    ->helperText(fn (): ?string => Gate::allows('update', new DisputeType) ? __('cases.civil.dispute_type_help') : null),
                ToggleButtons::make('liability')
                    ->label(__('cases.civil.liability'))
                    ->options(CivilLiability::options())
                    ->inline(),
                TextInput::make('claim_value_eur')->label(__('cases.civil.claim_value_eur'))->numeric()->minValue(0)->prefix('€'),
                ToggleButtons::make('legal_aid')->label(__('cases.civil.legal_aid'))->boolean(__('app.yes'), __('app.no'))->inline()->grouped(),
                ToggleButtons::make('mediation_attempted')->label(__('cases.civil.mediation_attempted'))->boolean(__('app.yes'), __('app.no'))->inline()->grouped(),
            ]);
    }
}
