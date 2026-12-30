<?php

use App\Enums\CaseType;
use App\Enums\WorkflowStatus;
use App\Livewire\Portal\CaseSearch;
use App\Livewire\Portal\Statistics;
use App\Models\AdministrativeCaseDetail;
use App\Models\CivilCaseDetail;
use App\Models\CourtCase;
use App\Models\ExportLog;
use App\Models\Hearing;
use App\Models\Publication;
use App\Models\Reference\DisputeType;
use App\Models\Reference\Institution;
use App\Services\Anonymizer;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('redirects the root to the preferred language', function () {
    $this->get('/', ['Accept-Language' => 'en-GB,en;q=0.9'])->assertRedirect('/en');
    $this->get('/', ['Accept-Language' => 'de'])->assertRedirect('/sq');
    $this->get('/', ['Accept-Language' => 'sr-Latn-RS,sr;q=0.9'])->assertRedirect('/sr');
});

it('serves every page in Albanian, English and Serbian with SEO tags', function (string $locale, string $path, string $text) {
    $this->get("/{$locale}{$path}")
        ->assertOk()
        ->assertSee('<link rel="canonical"', false)
        ->assertSee('hreflang="sq"', false)
        ->assertSee('hreflang="en"', false)
        ->assertSee('hreflang="sr"', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee($text);
})->with([
    ['sq', '', 'Monitorimi i gjykatave'],
    ['en', '', 'Court monitoring in Kosovo'],
    ['sq', '/cases', 'Kërko lëndët e monitoruara'],
    ['en', '/reports', 'Reports & publications'],
    ['sq', '/methodology', 'Metodologjia'],
    ['en', '/about', 'About the programme'],
    ['sq', '/data-protection', '06/L-082'],
    ['en', '/open-data', 'Open data'],
    ['sr', '', 'Monitoring sudova na Kosovu'],
    ['sr', '/cases', 'Pretraga praćenih predmeta'],
    ['sr', '/methodology', 'Metodologija'],
    ['sr', '/data-protection', '06/L-082'],
]);

it('lists the other pages beside the text of a content page', function () {
    $this->get('/sq/about')
        ->assertOk()
        ->assertSee('Lexoni edhe')
        ->assertSee('href="'.route('portal.methodology', ['locale' => 'sq']).'"', false)
        ->assertSee('href="'.route('portal.open-data', ['locale' => 'sq']).'"', false);

    $this->get('/en/open-data')->assertOk()->assertSee('Read also');
});

it('rejects unknown languages', function () {
    $this->get('/de')->assertNotFound();
});

it('publishes a sitemap with both languages', function () {
    $case = CourtCase::factory()->approved()->create();

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee(url('/sq/methodology'), false)
        ->assertSee(url('/en/methodology'), false)
        ->assertSee(url('/sq/cases/'.$case->public_ref), false);
});

it('shows only verified cases in the public case search and detail', function () {
    $approved = CourtCase::factory()->approved()->create();
    $draft = CourtCase::factory()->create();

    Livewire::test(CaseSearch::class)
        ->assertSee($approved->public_code)
        ->assertDontSee($draft->public_code);

    $this->get('/sq/cases/'.$approved->public_ref)->assertOk()->assertSee($approved->public_code);
    $this->get('/sq/cases/'.$draft->public_ref)->assertNotFound();
});

it('describes a criminal case by its offences and the other kinds by their lawsuit', function () {
    $dispute = DisputeType::query()->create(['name_sq' => 'Kontest prove', 'name_en' => 'Test dispute', 'name_sr' => 'Probni spor', 'is_active' => true]);
    $body = Institution::query()->create(['name_sq' => 'Ministria e Provave', 'name_en' => 'Ministry of Tests', 'is_active' => true]);

    $criminal = CourtCase::factory()->approved()->create(['type' => CaseType::CriminalGeneral]);
    $civil = CourtCase::factory()->approved()->create(['type' => CaseType::Civil]);
    CivilCaseDetail::query()->create(['case_id' => $civil->id, 'dispute_type_id' => $dispute->id]);
    $administrative = CourtCase::factory()->approved()->create(['type' => CaseType::Administrative]);
    AdministrativeCaseDetail::query()->create(['case_id' => $administrative->id, 'institution_id' => $body->id]);
    $commercial = CourtCase::factory()->approved()->create(['type' => CaseType::Economic]);

    $this->get('/sq/cases/'.$criminal->public_ref)->assertOk()->assertSee('Veprat penale')->assertDontSee('Padia');
    $this->get('/sq/cases/'.$civil->public_ref)->assertOk()
        ->assertSee('Padia')->assertSee('Lloji i kontestit: Kontest prove')
        ->assertDontSee('Veprat penale')->assertDontSee('Vepra nuk është regjistruar');
    $this->get('/sq/cases/'.$administrative->public_ref)->assertOk()->assertSee('Organi i paditur: Ministria e Provave')->assertDontSee('Veprat penale');
    $this->get('/sq/cases/'.$commercial->public_ref)->assertOk()->assertSee('Të dhënat e padisë nuk janë regjistruar')->assertDontSee('Vepra nuk');
    $this->get('/en/cases/'.$civil->public_ref)->assertOk()->assertSee('Lawsuit')->assertSee('Type of dispute: Test dispute');

    app()->setLocale('sq');
    Livewire::test(CaseSearch::class)
        ->assertSee('Lloji i kontestit: Kontest prove')
        ->assertSee('Organi i paditur: Ministria e Provave')
        ->set('q', 'kontest prove')
        ->assertSee($civil->public_code)
        ->assertDontSee($administrative->public_code)
        ->set('q', 'Ministry of Tests')
        ->assertSee($administrative->public_code)
        ->assertDontSee($civil->public_code);
});

it('suppresses aggregate cells under five', function () {
    expect(Anonymizer::suppress(4))->toBeNull()
        ->and(Anonymizer::suppress(0))->toBeNull()
        ->and(Anonymizer::suppress(5))->toBe(5)
        ->and(Anonymizer::rate(4, 100))->toBeNull()
        ->and(Anonymizer::rate(10, 4))->toBeNull()
        ->and(Anonymizer::rate(10, 40))->toBe(25.0)
        ->and(Anonymizer::statistic(120.5, 3))->toBeNull()
        ->and(Anonymizer::display(null))->toBe('<5');
});

it('hides small numbers in the public statistics', function () {
    $case = CourtCase::factory()->approved()->create();
    foreach (range(1, 3) as $n) {
        $hearing = Hearing::factory()->forCase($case)->make(['hearing_date' => now()->subDays($n)->toDateString()]);
        $hearing->status = WorkflowStatus::Approved;
        $hearing->save();
    }

    Livewire::test(Statistics::class)
        ->assertViewHas('headline', fn (array $headline) => $headline['hearings'] === null && $headline['cases'] === null && $headline['courts'] === 1)
        ->assertSeeHtml('data-stat="hearings">&lt;5<');
});

it('offers aggregate open-data CSVs and logs each download', function () {
    $response = $this->get('/en/open-data/cases-by-type.csv')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($response->getContent())->toContain('Type of case')
        ->and(ExportLog::query()->where('context', 'public')->where('resource', 'open-data:cases-by-type')->exists())->toBeTrue();

    $this->get('/en/open-data/unknown.csv')->assertNotFound();
});

it('lists published reports and serves their files', function () {
    Storage::fake('local');
    Storage::disk('local')->put('publications/r.pdf', '%PDF-1.4');
    $published = Publication::query()->create(['slug' => 'r', 'type' => 'report', 'title_sq' => 'Raporti R', 'title_en' => 'Report R', 'published_on' => now()->subDay(), 'is_published' => true, 'file_disk' => 'local', 'file_path' => 'publications/r.pdf']);
    Publication::query()->create(['slug' => 'hidden', 'type' => 'report', 'title_sq' => 'I fshehur', 'published_on' => now()->subDay(), 'is_published' => false]);

    $this->get('/en/reports')->assertOk()->assertSee('Report R')->assertDontSee('I fshehur');
    $this->get('/sq/reports/r')->assertOk()->assertSee('Raporti R');
    $this->get('/sq/reports/r/download')->assertOk();
    $this->get('/sq/reports/hidden')->assertNotFound();
});

it('keeps the language of Livewire updates', function () {
    app()->setLocale('en');

    Livewire::test(CaseSearch::class)
        ->assertSet('locale', 'en')
        ->set('type', 'civil')
        ->assertSee('Offence, article or lawsuit');
});
