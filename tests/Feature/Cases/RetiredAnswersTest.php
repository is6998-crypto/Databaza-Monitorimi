<?php

use App\Enums\CaseCategory;
use App\Enums\CaseType;
use App\Enums\HearingType;
use App\Enums\Role;
use App\Enums\StageType;
use App\Filament\Admin\Resources\Cases\Pages\ViewCourtCase;
use App\Filament\Admin\Resources\Cases\RelationManagers\StagesRelationManager;
use App\Filament\Admin\Resources\Hearings\Pages\CreateHearing;
use App\Filament\Admin\Resources\Hearings\Pages\EditHearing;
use App\Models\CaseStage;
use App\Models\CourtCase;
use App\Models\Hearing;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

/*
 * Changes asked for by the monitoring team: no second hearing for new entries, the decision on the indictment named
 * with KHAKP, the position of the accused at the time of the charge, and no sentence requested by the prosecutor.
 */

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('no longer offers the second hearing as a stage, but keeps it on a case that has one', function () {
    $this->actingAs(userWithRole(Role::Editor));
    $case = CourtCase::factory()->create(['type' => CaseType::CriminalGeneral]);

    expect(StageType::optionsFor(CaseCategory::Criminal))->not->toHaveKey(StageType::SecondHearing->value)
        ->toHaveKey(StageType::InitialHearing->value)
        ->and(StageType::IndictmentDecision->getLabel())->toBe('Vendimi për aktakuzën (KHAKP)');

    $manager = fn () => Livewire::test(StagesRelationManager::class, ['ownerRecord' => $case, 'pageClass' => ViewCourtCase::class]);

    $manager()
        ->mountAction(TestAction::make('create')->table())
        ->assertFormFieldExists('stage', fn (Select $field): bool => ! array_key_exists(StageType::SecondHearing->value, $field->getOptions()));

    $old = CaseStage::query()->create(['case_id' => $case->id, 'stage' => StageType::SecondHearing, 'date' => '2022-03-01']);

    $manager()
        ->mountAction(TestAction::make('edit')->table($old))
        ->assertFormFieldExists('stage', fn (Select $field): bool => ($field->getOptions()[StageType::SecondHearing->value] ?? null) === 'Seanca e dytë');
});

it('no longer offers the second hearing as a hearing type, but an older hearing keeps it', function () {
    $this->actingAs(userWithRole(Role::Editor));
    $case = CourtCase::factory()->approved()->create(['type' => CaseType::CriminalGeneral]);

    expect(HearingType::optionsFor(CaseCategory::Criminal))->not->toHaveKey(HearingType::Second->value)
        ->and(HearingType::optionsFor(null))->toHaveKey(HearingType::Second->value); // filters still find old ones

    Livewire::withQueryParams(['case' => $case->id])
        ->test(CreateHearing::class)
        ->fillForm(['case_id' => $case->id])
        ->assertFormFieldExists('hearing_type', fn (Select $field): bool => ! array_key_exists(HearingType::Second->value, $field->getOptions()));

    $hearing = Hearing::factory()->forCase($case)->create(['hearing_type' => HearingType::Second, 'hearing_date' => '2022-03-01']);

    Livewire::test(EditHearing::class, ['record' => $hearing->getRouteKey()])
        ->assertFormSet(['hearing_type' => HearingType::Second->value])
        ->assertFormFieldExists('hearing_type', fn (Select $field): bool => array_key_exists(HearingType::Second->value, $field->getOptions()));
});

it('leaves the second hearing out of the monitor app', function () {
    $user = monitorUser([basicCourt()->id]);

    $bootstrap = $this->actingAs($user)->getJson('/m/api/bootstrap')->assertOk();

    expect($bootstrap->json('options.hearing_types'))->not->toHaveKey('second')
        ->and($bootstrap->json('category_options.criminal.hearing_types'))->not->toHaveKey('second')->toHaveKey('initial');
});

it('names the position of the accused at the time of the charge', function () {
    expect(__('cases.parties.position'))->toBe('Pozita e mbajtur në kohën kur është akuzuar')
        ->and(__('cases.parties.position', [], 'en'))->toBe('Position held at the time of the charge');
});

it('keeps only the sentence the court imposed', function () {
    expect(Schema::hasColumn('sentences', 'kind'))->toBeFalse()
        ->and(enum_exists('App\Enums\SentenceKind'))->toBeFalse();
});
