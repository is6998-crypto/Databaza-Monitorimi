<?php

namespace App\Filament\Admin\Resources\Cases\RelationManagers;

use App\Enums\Appellant;
use App\Enums\CaseCategory;
use App\Enums\CourtLevel;
use App\Enums\DecisionForm;
use App\Enums\DecisionKind;
use App\Enums\ExtraordinaryRemedy;
use App\Enums\StageType;
use App\Filament\Admin\Support\RefSelect;
use App\Models\CaseStage;
use App\Models\CourtCase;
use App\Models\Reference\Applicant;
use App\Models\Reference\Court;
use App\Models\Reference\CourtBranch;
use App\Models\Reference\Prosecutor;
use App\Services\StageChronology;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Stages timeline: one row per milestone with a date and an outcome. Dates must be chronological.
 */
class StagesRelationManager extends RelationManager
{
    use AuthorizesThroughCase;

    protected static string $relationship = 'stages';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedQueueList;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('cases.tabs.stages');
    }

    public static function stage(mixed $state): ?StageType
    {
        return $state instanceof StageType ? $state : StageType::tryFrom((string) $state);
    }

    public function form(Schema $schema): Schema
    {
        /** @var CourtCase $case */
        $case = $this->getOwnerRecord();
        $category = $case->type->category();

        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                // Only the stages of the case's kind, each once.
                Select::make('stage')
                    ->label(__('cases.stages.stage'))
                    ->options(function (?CaseStage $record) use ($case, $category): array {
                        $taken = $case->stages()->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey()))->pluck('stage')->map(fn ($stage) => $stage instanceof StageType ? $stage->value : $stage)->all();
                        $options = StageType::optionsFor($category);

                        // A stage of another kind (an older record) stays selectable on its own row.
                        if ($record !== null && ! isset($options[$record->stage->value])) {
                            $options[$record->stage->value] = $record->stage->getLabel();
                        }

                        return array_diff_key($options, array_flip($taken));
                    })
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($category): void {
                        if (static::stage($state)?->recordsCourt() && blank($get('court_id'))) {
                            [$court, $branch] = static::secondInstance($category);
                            $set('court_id', $court);
                            $set('court_branch_id', $branch);
                        }
                    }),
                DatePicker::make('date')
                    ->label(__('cases.stages.date'))
                    ->rules([
                        fn (Get $get, ?CaseStage $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record, $case): void {
                            $stage = static::stage($get('stage'));

                            if ($stage === null || blank($value)) {
                                return;
                            }

                            if ($error = StageChronology::check($case, $stage, (string) $value, $record?->getKey())) {
                                $fail($error);
                            }
                        },
                    ]),
                Select::make('outcome')
                    ->label(__('cases.stages.outcome'))
                    ->options(fn (Get $get): array => ($stage = static::stage($get('stage'))) ? StageType::optionsForOutcome($stage) : [])
                    ->visible(fn (Get $get): bool => static::stage($get('stage'))?->hasOutcome() ?? false),
                ToggleButtons::make('decision_form')
                    ->label(__('cases.stages.decision_form'))
                    ->options(DecisionForm::options())
                    ->inline()
                    ->grouped()
                    ->visible(fn (Get $get): bool => static::stage($get('stage'))?->hasDecisionForm() ?? false),
                ToggleButtons::make('decision_kinds')
                    ->label(__('cases.stages.decision_kinds'))
                    ->options(fn (Get $get): array => static::labels(static::stage($get('stage'))?->decisionKinds() ?? []))
                    ->multiple()
                    ->inline()
                    ->visible(fn (Get $get): bool => (static::stage($get('stage'))?->decisionKinds() ?? []) !== [])
                    ->columnSpanFull(),
                // Revision only under Law 08/L-182; the two older remedies stay on the records that have them.
                Select::make('remedy')
                    ->label(__('cases.stages.remedy'))
                    ->options(fn (?CaseStage $record): array => static::labels(array_values(array_unique([...ExtraordinaryRemedy::current(), ...array_filter([$record?->remedy])], SORT_REGULAR))))
                    ->default(ExtraordinaryRemedy::Revision->value)
                    ->visible(fn (Get $get): bool => static::stage($get('stage'))?->hasRemedy() ?? false),
                RefSelect::make('court_id', Court::class, fn (Builder $query) => $query->whereIn('level', array_map(fn (CourtLevel $level): string => $level->value, static::secondInstanceLevels($category))))
                    ->label(__('cases.stages.court'))
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('court_branch_id', null))
                    ->visible(fn (Get $get): bool => static::stage($get('stage'))?->recordsCourt() ?? false),
                RefSelect::make('court_branch_id', CourtBranch::class, fn (Builder $query, Get $get) => $query->where('court_id', $get('court_id')))
                    ->label(__('cases.stages.court_branch'))
                    ->visible(fn (Get $get): bool => (static::stage($get('stage'))?->recordsCourt() ?? false) && filled($get('court_id')) && CourtBranch::query()->where('court_id', $get('court_id'))->exists()),
                RefSelect::make('applicant_id', Applicant::class)
                    ->label(__('cases.stages.applicant'))
                    ->visible(fn (Get $get): bool => static::stage($get('stage'))?->needsApplicant() ?? false),
                RefSelect::make('prosecutor_id', Prosecutor::class)
                    ->label(__('cases.stages.prosecutor'))
                    ->visible(fn (Get $get): bool => static::stage($get('stage'))?->needsProsecutor() ?? false),
                Toggle::make('is_direct_indictment')
                    ->label(__('cases.stages.direct_indictment'))
                    ->visible(fn (Get $get): bool => static::stage($get('stage'))?->canBeDirectIndictment() ?? false),
                Select::make('appellant')
                    ->label(fn (Get $get): string => static::stage($get('stage')) === StageType::CivilRevisionFiled ? __('cases.stages.filed_by') : __('cases.stages.appellant'))
                    ->options(Appellant::optionsFor($category))
                    ->visible(fn (Get $get): bool => static::stage($get('stage'))?->needsAppellant() ?? false),
                Textarea::make('notes')->label(__('cases.fields.notes'))->rows(2)->columnSpanFull(),
            ]);
    }

    /**
     * @param  list<\BackedEnum&HasLabel>  $cases
     * @return array<string, string>
     */
    protected static function labels(array $cases): array
    {
        $labels = [];

        foreach ($cases as $case) {
            $labels[(string) $case->value] = (string) $case->getLabel();
        }

        return $labels;
    }

    /**
     * Where an appeal is decided: the Court of Appeals, or the Commercial Court's Second Instance Chamber.
     * Administrative appeals are open: Law 08/L-182 names a second-instance court without saying which.
     *
     * @return list<CourtLevel>
     */
    public static function secondInstanceLevels(CaseCategory $category): array
    {
        return match ($category) {
            CaseCategory::Commercial => [CourtLevel::Commercial, CourtLevel::Appeal],
            CaseCategory::Administrative => [CourtLevel::Appeal, CourtLevel::Administrative],
            default => [CourtLevel::Appeal],
        };
    }

    /**
     * The court (and chamber) proposed for a second-instance decision.
     *
     * @return array{0: int|null, 1: int|null}
     */
    public static function secondInstance(CaseCategory $category): array
    {
        return match ($category) {
            CaseCategory::Civil => [Court::query()->where('code', 'GJA')->value('id'), null],
            CaseCategory::Commercial => ($court = Court::query()->where('code', 'GJK')->value('id')) === null
                ? [null, null]
                : [$court, CourtBranch::query()->where('court_id', $court)->where('name_sq', 'Dhoma e Shkallës së Dytë')->value('id')],
            default => [null, null],
        };
    }

    public function table(Table $table): Table
    {
        $order = collect(StageType::cases())
            ->map(fn (StageType $stage, int $index): string => "WHEN '{$stage->value}' THEN {$index}")
            ->implode(' ');

        return $table
            ->modelLabel(__('cases.stages.record'))
            ->recordTitle(fn (CaseStage $record): string => $record->stage->getLabel())
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['applicant', 'prosecutor', 'court', 'courtBranch'])->orderByRaw("CASE stage {$order} END"))
            ->paginated(false)
            ->columns([
                TextColumn::make('stage')->label(__('cases.stages.stage'))->weight('medium')->icon(Heroicon::OutlinedFlag),
                TextColumn::make('date')->label(__('cases.stages.date'))->date()->placeholder('—'),
                TextColumn::make('days_since_previous')
                    ->label(__('cases.stages.days_since_previous'))
                    ->state(function (CaseStage $record): ?int {
                        if ($record->date === null) {
                            return null;
                        }

                        $previous = DB::table('case_stages')
                            ->where('case_id', $record->case_id)
                            ->whereNotNull('date')
                            ->where('date', '<=', $record->date->toDateString())
                            ->where('id', '!=', $record->id)
                            ->max('date');

                        return $previous ? (int) $record->date->diffInDays($previous, true) : null;
                    })
                    ->placeholder('—')
                    ->alignEnd(),
                TextColumn::make('outcome')->label(__('cases.stages.outcome'))->badge()->placeholder('—'),
                TextColumn::make('details')
                    ->label(__('cases.stages.details'))
                    ->state(fn (CaseStage $record): string => collect([
                        $record->applicant?->label(),
                        $record->prosecutor?->name,
                        $record->appellant?->getLabel(),
                        $record->decision_form?->getLabel(),
                        ...array_map(fn (string $kind): string => DecisionKind::tryFrom($kind)?->getLabel() ?? $kind, $record->decision_kinds ?? []),
                        $record->remedy?->getLabel(),
                        $record->court?->label(),
                        $record->courtBranch?->label(),
                        $record->is_direct_indictment ? __('cases.stages.direct_indictment') : null,
                    ])->filter()->implode(' · '))
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->headerActions([
                CreateAction::make()->label(__('cases.stages.add'))->modalHeading(__('cases.stages.add')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading(__('cases.stages.empty'));
    }
}
