<?php

use App\Enums\CaseCategory;
use App\Enums\CaseType;
use App\Enums\Role;
use App\Filament\Admin\Resources\Cases\Pages\CreateCourtCase;
use App\Filament\Admin\Resources\Cases\Pages\EditCourtCase;
use App\Filament\Admin\Resources\Hearings\Pages\CreateHearing;
use App\Filament\Admin\Support\CaseCategoryFields;
use App\Models\CourtCase;
use App\Models\Reference\Court;
use App\Models\Reference\Department;
use App\Models\Reference\Division;
use App\Services\Reference\CourtStructure;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| Courts, departments and divisions belong to kinds of case: a criminal case cannot be registered at the
| Administrative Court, a civil case is not offered the Serious Crimes Department, and so on.
*/

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(userWithRole(Role::Editor));
});

function coded(string $model, string $code): int
{
    return (int) $model::query()->where('code', $code)->value('id');
}

function division(string $name): int
{
    return (int) Division::query()->where('name_sq', $name)->value('id');
}

/**
 * Option ids of a select, recently used values (grouped) included.
 *
 * @return list<int>
 */
function optionIds(Select $field): array
{
    $ids = [];

    foreach ($field->getOptions() as $key => $option) {
        // Recently used values come in groups (label => [id => label]); keys are ids, so no array_merge.
        foreach (is_array($option) ? array_keys($option) : [$key] as $id) {
            $ids[] = (int) $id;
        }
    }

    sort($ids);

    return array_values(array_unique($ids));
}

/**
 * @param  list<int>  $ids
 * @return list<int>
 */
function sorted(array $ids): array
{
    sort($ids);

    return $ids;
}

function caseForm(CaseCategory $category): Testable
{
    return Livewire::withQueryParams(['category' => $category->value])->test(CreateCourtCase::class);
}

it('offers each kind of case only the courts that hear it', function () {
    $levels = fn (Select $field): array => Court::query()->whereKey(optionIds($field))->pluck('level')->map->value->unique()->sort()->values()->all();

    caseForm(CaseCategory::Criminal)->assertFormFieldExists('court_id', fn (Select $field): bool => $levels($field) === ['appeal', 'basic', 'supreme']);
    caseForm(CaseCategory::Civil)->assertFormFieldExists('court_id', fn (Select $field): bool => $levels($field) === ['appeal', 'basic', 'supreme']);
    caseForm(CaseCategory::Administrative)->assertFormFieldExists('court_id', fn (Select $field): bool => optionIds($field) === sorted([coded(Court::class, 'GJAD'), coded(Court::class, 'GJS')]));
    caseForm(CaseCategory::Commercial)->assertFormFieldExists('court_id', fn (Select $field): bool => optionIds($field) === sorted([coded(Court::class, 'GJK'), coded(Court::class, 'GJS')]));
});

it('offers the departments and divisions of the kind of case', function () {
    $prishtina = coded(Court::class, 'GJTH-PR');

    caseForm(CaseCategory::Criminal)
        ->fillForm(['type' => CaseType::CriminalGeneral->value, 'court_id' => $prishtina])
        ->assertFormFieldExists('department_id', fn (Select $field): bool => optionIds($field) === sorted(array_map(fn (string $code): int => coded(Department::class, $code), ['GEN', 'JUV', 'SER', 'SPE'])))
        ->fillForm(['department_id' => coded(Department::class, 'GEN')])
        ->assertFormFieldExists('division_id', fn (Select $field): bool => optionIds($field) === sorted([division('Divizioni Penal'), division('Divizioni për Kundërvajtje')]));

    caseForm(CaseCategory::Civil)
        ->fillForm(['court_id' => $prishtina])
        ->assertFormFieldExists('department_id', fn (Select $field): bool => optionIds($field) === [coded(Department::class, 'GEN')])
        ->fillForm(['department_id' => coded(Department::class, 'GEN')])
        ->assertFormFieldExists('division_id', fn (Select $field): bool => optionIds($field) === [division('Divizioni Civil')]);

    // The departments for administrative and commercial matters no longer exist; the administrative court has
    // its Administrative and Fiscal divisions directly.
    caseForm(CaseCategory::Administrative)
        ->fillForm(['court_id' => coded(Court::class, 'GJAD')])
        ->assertFormFieldHidden('department_id')
        ->assertFormFieldExists('division_id', fn (Select $field): bool => optionIds($field) === sorted([division('Divizioni Administrativ'), division('Divizioni Fiskal')]));
});

it('refuses a court, department or division of another kind of case', function () {
    $prishtina = coded(Court::class, 'GJTH-PR');

    caseForm(CaseCategory::Criminal)
        ->fillForm(['type' => CaseType::CriminalGeneral->value, 'court_id' => coded(Court::class, 'GJAD')])
        ->call('create')
        ->assertHasFormErrors(['court_id']);

    caseForm(CaseCategory::Civil)
        ->fillForm(['court_id' => $prishtina, 'department_id' => coded(Department::class, 'SER')])
        ->call('create')
        ->assertHasFormErrors(['department_id']);

    caseForm(CaseCategory::Civil)
        ->fillForm(['court_id' => $prishtina, 'department_id' => coded(Department::class, 'GEN'), 'division_id' => division('Divizioni Penal')])
        ->call('create')
        ->assertHasFormErrors(['division_id']);

    caseForm(CaseCategory::Commercial)
        ->fillForm(['court_id' => coded(Court::class, 'GJK'), 'department_id' => coded(Department::class, 'COM')])
        ->call('create')
        ->assertHasFormErrors(['department_id']);

    caseForm(CaseCategory::Civil)
        ->fillForm(['court_id' => $prishtina, 'department_id' => coded(Department::class, 'GEN'), 'division_id' => division('Divizioni Civil'), 'court_case_number' => 'C.nr.300/2026'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CourtCase::query()->where('court_case_number', 'C.nr.300/2026')->exists())->toBeTrue();
});

it('keeps what an older case already has when it is edited', function () {
    // Imported before the kinds were set: a civil case in the Serious Crimes Department.
    $case = CourtCase::factory()->type(CaseType::Civil)->create(['court_id' => coded(Court::class, 'GJTH-PR'), 'department_id' => coded(Department::class, 'SER')]);

    Livewire::test(EditCourtCase::class, ['record' => $case->getRouteKey()])
        ->assertFormFieldVisible('department_id')
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm(['court_id' => coded(Court::class, 'GJAD')])
        ->call('save')
        ->assertHasFormErrors(['court_id']);

    expect($case->fresh()->department_id)->toBe(coded(Department::class, 'SER'));
});

it('lets editors change which kinds a department hears; a department without kinds hears all', function () {
    $prishtina = coded(Court::class, 'GJTH-PR');
    $juvenile = Department::query()->where('code', 'JUV')->firstOrFail();
    $juvenile->update(['case_categories' => ['criminal', 'civil']]);

    caseForm(CaseCategory::Civil)
        ->fillForm(['court_id' => $prishtina])
        ->assertFormFieldExists('department_id', fn (Select $field): bool => in_array($juvenile->id, optionIds($field), true));

    $any = Department::query()->create(['name_sq' => 'Departamenti i Ri', 'is_active' => true]);

    foreach (CaseCategory::cases() as $category) {
        expect($any->hearsCategory($category))->toBeTrue();
    }

    // The structure sync keeps kinds set in the panel.
    $general = Department::query()->where('code', 'GEN')->firstOrFail();
    $general->update(['case_categories' => ['criminal']]);
    app(CourtStructure::class)->sync();

    expect($general->fresh()->case_categories)->toBe(['criminal'])
        ->and(Department::query()->where('code', 'ADM')->value('is_active'))->toBeFalse();
});

it('offers a hearing only the courts that hear its case', function () {
    $case = CourtCase::factory()->type(CaseType::Civil)->create(['court_id' => coded(Court::class, 'GJTH-PR')]);

    Livewire::withQueryParams(['case' => $case->id])->test(CreateHearing::class)
        ->assertFormFieldExists('court_id', fn (Select $field): bool => ! in_array(coded(Court::class, 'GJAD'), optionIds($field), true)
            && ! in_array(coded(Court::class, 'GJK'), optionIds($field), true)
            && in_array(coded(Court::class, 'GJA'), optionIds($field), true))
        ->fillForm(['court_id' => coded(Court::class, 'GJK')])
        ->call('create')
        ->assertHasFormErrors(['court_id']);
});

it('reads the kinds of case from a CSV column', function () {
    $resolve = CaseCategoryFields::csvColumn()['resolve'];

    expect($resolve('criminal|Civile'))->toBe(['criminal', 'civil'])
        ->and($resolve('Commercial, upravni'))->toBe(['commercial', 'administrative'])
        ->and($resolve('penale|family'))->toBeNull();
});
