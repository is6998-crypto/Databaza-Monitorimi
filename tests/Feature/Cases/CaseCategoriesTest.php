<?php

use App\Enums\AdministrativeDecision;
use App\Enums\AdministrativeRemedy;
use App\Enums\CaseCategory;
use App\Enums\CaseType;
use App\Enums\Role;
use App\Filament\Admin\Resources\Cases\CourtCaseResource;
use App\Filament\Admin\Resources\Cases\Pages\CreateCourtCase;
use App\Filament\Admin\Resources\Cases\Pages\EditCourtCase;
use App\Filament\Admin\Resources\Cases\Pages\ListCourtCases;
use App\Models\CourtCase;
use App\Models\FormDraft;
use App\Models\Reference\Court;
use App\Models\Reference\DisputeType;
use App\Models\Reference\Institution;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| The four kinds of case the courts register: criminal, civil, administrative and commercial. Registering a case
| starts with choosing one, and each kind opens its own form.
*/

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

function createCase(CaseCategory $category): Testable
{
    return Livewire::withQueryParams(['category' => $category->value])->test(CreateCourtCase::class);
}

it('puts every case type in one of the four kinds', function () {
    expect(CaseCategory::Criminal->types())->toBe(CaseType::criminal())
        ->and(CaseCategory::Civil->onlyType())->toBe(CaseType::Civil)
        ->and(CaseCategory::Administrative->onlyType())->toBe(CaseType::Administrative)
        // Economic cases are the commercial ones; the stored value stays "economic".
        ->and(CaseCategory::Commercial->onlyType())->toBe(CaseType::Economic)
        ->and(CaseType::Economic->getLabel())->toBe('Komerciale')
        ->and(collect(CaseCategory::cases())->flatMap->types()->count())->toBe(count(CaseType::cases()));
});

it('asks which kind of case is being registered before showing a form', function () {
    $this->actingAs(userWithRole(Role::Editor));

    $response = $this->get(CourtCaseResource::getUrl('create'))
        ->assertOk()
        ->assertSee(__('cases.create.choose_title'))
        ->assertDontSee(__('cases.fields.court_case_number'));

    foreach (CaseCategory::cases() as $category) {
        $response->assertSee($category->getLabel())
            ->assertSee(CreateCourtCase::urlFor($category), escape: false);
    }

    $this->get(CreateCourtCase::urlFor(CaseCategory::Civil))
        ->assertOk()
        ->assertSee(__('cases.create.title', ['category' => 'civile']))
        ->assertSee(__('cases.fields.court_case_number'))
        ->assertDontSee('data-case-categories', escape: false);
});

it('offers only the criminal types on the criminal form, with the criminal fields', function () {
    $court = basicCourt();
    $this->actingAs(monitorUser([$court->id]));

    createCase(CaseCategory::Criminal)
        ->assertFormFieldExists('type', fn (Select $field): bool => array_keys($field->getOptions()) === CaseCategory::Criminal->typeValues())
        ->assertFormFieldVisible('prosecutor_id')
        ->assertFormFieldVisible('indictment_number')
        ->assertFormFieldVisible('in_detention')
        ->assertDontSee(__('cases.sections.civil'))
        ->assertDontSee(__('cases.sections.administrative'))
        ->fillForm(['type' => CaseType::Civil->value, 'court_id' => $court->id])
        ->call('create')
        ->assertHasFormErrors(['type']);

    createCase(CaseCategory::Criminal)
        ->fillForm(['type' => CaseType::CriminalSerious->value, 'court_id' => $court->id, 'court_case_number' => 'PKR.nr.900/2026'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CourtCase::query()->where('court_case_number', 'PKR.nr.900/2026')->sole()->type)->toBe(CaseType::CriminalSerious);
});

it('registers civil, administrative and commercial cases without asking for the type, each with its own details', function () {
    $court = basicCourt();
    $this->actingAs(monitorUser([$court->id]));
    $dispute = fn (string $code): int => (int) DisputeType::query()->where('code', $code)->value('id');
    $institution = Institution::query()->create(['name_sq' => 'Ministria Provë', 'is_active' => true]);

    createCase(CaseCategory::Civil)
        ->assertFormFieldHidden('type')
        ->assertFormFieldHidden('prosecutor_id')
        ->assertFormFieldHidden('indictment_number')
        ->assertSee(__('cases.sections.civil'))
        ->assertDontSee(__('cases.sections.administrative'))
        ->fillForm(['court_id' => $court->id, 'court_case_number' => 'C.nr.10/2026', 'civilDetails' => ['dispute_type_id' => $dispute('property')]])
        ->call('create')
        ->assertHasNoFormErrors();

    createCase(CaseCategory::Commercial)
        ->assertSee(__('cases.sections.commercial'))
        ->fillForm(['court_id' => Court::query()->where('code', 'GJK')->value('id'), 'court_case_number' => 'C.EK.nr.11/2026', 'civilDetails' => ['dispute_type_id' => $dispute('contract')]])
        ->call('create')
        ->assertHasNoFormErrors();

    createCase(CaseCategory::Administrative)
        ->assertSee(__('cases.sections.administrative'))
        ->assertDontSee(__('cases.sections.civil'))
        ->fillForm(['court_id' => Court::query()->where('code', 'GJAD')->value('id'), 'court_case_number' => 'A.nr.12/2026', 'administrativeDetails' => [
            'institution_id' => $institution->id,
            'first_instance_decision' => AdministrativeDecision::Rejected->value,
            'legal_remedy' => AdministrativeRemedy::None->value,
        ]])
        ->call('create')
        ->assertHasNoFormErrors();

    $civil = CourtCase::query()->where('court_case_number', 'C.nr.10/2026')->sole();
    $commercial = CourtCase::query()->where('court_case_number', 'C.EK.nr.11/2026')->sole();
    $administrative = CourtCase::query()->where('court_case_number', 'A.nr.12/2026')->sole();

    expect($civil->type)->toBe(CaseType::Civil)
        ->and($civil->civilDetails?->disputeType?->code)->toBe('property')
        ->and($commercial->type)->toBe(CaseType::Economic)
        ->and($commercial->civilDetails?->disputeType?->code)->toBe('contract')
        ->and($administrative->type)->toBe(CaseType::Administrative)
        ->and($administrative->administrativeDetails?->institution_id)->toBe($institution->id)
        ->and($administrative->administrativeDetails?->first_instance_decision)->toBe(AdministrativeDecision::Rejected)
        ->and($administrative->administrativeDetails?->legal_remedy)->toBe(AdministrativeRemedy::None)
        ->and($civil->prosecutor_id)->toBeNull();
});

it('keeps a separate draft for each kind and shows it on the chooser', function () {
    $court = basicCourt();
    $user = monitorUser([$court->id]);
    $this->actingAs($user);

    createCase(CaseCategory::Civil)
        ->fillForm(['court_case_number' => 'C.nr.77/2026'])
        ->call('autosaveDraft');

    expect(FormDraft::query()->where('user_id', $user->id)->pluck('form_key')->all())->toBe(['case:create:civil']);

    createCase(CaseCategory::Criminal)->assertSet('draftRestored', false);
    createCase(CaseCategory::Civil)
        ->assertSet('draftRestored', true)
        ->assertSchemaStateSet(['court_case_number' => 'C.nr.77/2026']);

    // The chooser itself saves nothing and shows which kind has an unfinished draft.
    Livewire::withQueryParams([])->test(CreateCourtCase::class)
        ->call('autosaveDraft')
        ->assertSeeHtml('data-case-category-draft');

    expect(FormDraft::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('keeps the kind of case fixed when editing', function () {
    $court = basicCourt();
    $this->actingAs(userWithRole(Role::Editor));
    $criminal = CourtCase::factory()->type(CaseType::CriminalGeneral)->create(['court_id' => $court->id]);
    $civil = CourtCase::factory()->type(CaseType::Civil)->create(['court_id' => $court->id]);

    Livewire::test(EditCourtCase::class, ['record' => $criminal->getRouteKey()])
        ->assertFormFieldExists('type', fn (Select $field): bool => array_keys($field->getOptions()) === CaseCategory::Criminal->typeValues())
        ->fillForm(['type' => CaseType::CriminalCorruption->value])
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm(['type' => CaseType::Administrative->value])
        ->call('save')
        ->assertHasFormErrors(['type']);

    Livewire::test(EditCourtCase::class, ['record' => $civil->getRouteKey()])
        ->assertFormFieldHidden('type')
        ->assertFormFieldHidden('prosecutor_id')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($criminal->fresh()->type)->toBe(CaseType::CriminalCorruption)
        ->and($civil->fresh()->type)->toBe(CaseType::Civil);
});

it('lists each kind of case in its own tab', function () {
    $court = basicCourt();
    $this->actingAs(userWithRole(Role::Editor));
    $criminal = CourtCase::factory()->type(CaseType::CriminalCorruption)->create(['court_id' => $court->id]);
    $civil = CourtCase::factory()->type(CaseType::Civil)->create(['court_id' => $court->id]);
    $commercial = CourtCase::factory()->type(CaseType::Economic)->create(['court_id' => $court->id]);

    Livewire::test(ListCourtCases::class)
        ->assertCanSeeTableRecords([$criminal, $civil, $commercial])
        ->set('activeTab', CaseCategory::Commercial->value)
        ->assertCanSeeTableRecords([$commercial])
        ->assertCanNotSeeTableRecords([$criminal, $civil])
        ->set('activeTab', CaseCategory::Criminal->value)
        ->assertCanSeeTableRecords([$criminal])
        ->assertCanNotSeeTableRecords([$civil, $commercial]);
});
