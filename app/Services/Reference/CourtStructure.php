<?php

namespace App\Services\Reference;

use App\Enums\CaseCategory;
use App\Enums\CourtLevel;
use App\Models\Reference\Court;
use App\Models\Reference\CourtBranch;
use App\Models\Reference\Department;
use App\Models\Reference\Division;
use App\Models\Reference\ReferenceModel;
use Illuminate\Support\Facades\Schema;

/**
 * The public structure of the courts of Kosovo: every court with its branches or chambers, the departments
 * and divisions, and which departments exist in which court and branch.
 *
 * Used by the ReferenceDataSeeder (new databases) and by a migration (existing databases). Idempotent: rows are
 * matched by code or Albanian name, nothing is deleted, and a court or branch whose departments were already
 * set in the staff panel keeps them.
 */
class CourtStructure
{
    /**
     * Basic courts: code => [genitive name (sq), name (en), city, [branch (sq) => branch (en)]].
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: array<string, string>}>
     */
    private const BASIC_COURTS = [
        'GJTH-PR' => ['Prishtinës', 'Prishtina', 'Prishtina', ['Podujevë' => 'Podujevo', 'Graçanicë' => 'Gračanica', 'Lipjan' => 'Lipljan', 'Gllogoc' => 'Gllogoc', 'Fushë Kosovë' => 'Fushë Kosovë']],
        'GJTH-MI' => ['Mitrovicës', 'Mitrovica', 'Mitrovica', ['Leposaviq' => 'Leposavić', 'Vushtrri' => 'Vushtrri', 'Zubin Potok' => 'Zubin Potok', 'Skenderaj' => 'Skenderaj']],
        'GJTH-PE' => ['Pejës', 'Peja', 'Peja', ['Istog' => 'Istog', 'Klinë' => 'Klina', 'Deçan' => 'Deçan']],
        'GJTH-PZ' => ['Prizrenit', 'Prizren', 'Prizren', ['Dragash' => 'Dragash', 'Suharekë' => 'Suhareka']],
        'GJTH-FE' => ['Ferizajt', 'Ferizaj', 'Ferizaj', ['Kaçanik' => 'Kaçanik', 'Shtërpcë' => 'Štrpce']],
        'GJTH-GJ' => ['Gjilanit', 'Gjilan', 'Gjilan', ['Kamenicë' => 'Kamenica', 'Viti' => 'Vitia', 'Novobërdë' => 'Novo Brdo']],
        'GJTH-GJK' => ['Gjakovës', 'Gjakova', 'Gjakova', ['Malishevë' => 'Malisheva', 'Rahovec' => 'Rahovec']],
    ];

    /**
     * Serbian names (name_sr), as in the Serbian text of the Law on Courts: code => court; town (sq) => the town
     * in the locative ("u Prištini"); chamber, department and division (sq) => (sr).
     *
     * @var array<string, string>
     */
    private const COURTS_SR = [
        'GJTH-PR' => 'Osnovni sud u Prištini',
        'GJTH-MI' => 'Osnovni sud u Mitrovici',
        'GJTH-PE' => 'Osnovni sud u Peći',
        'GJTH-PZ' => 'Osnovni sud u Prizrenu',
        'GJTH-FE' => 'Osnovni sud u Uroševcu',
        'GJTH-GJ' => 'Osnovni sud u Gnjilanu',
        'GJTH-GJK' => 'Osnovni sud u Đakovici',
        'GJS' => 'Vrhovni sud',
        'GJA' => 'Apelacioni sud',
        'GJK' => 'Privredni sud',
        'GJAD' => 'Upravni sud',
    ];

    /** @var array<string, string> */
    private const TOWNS_SR = [
        'Podujevë' => 'Podujevu', 'Graçanicë' => 'Gračanici', 'Lipjan' => 'Lipljanu', 'Gllogoc' => 'Glogovcu', 'Fushë Kosovë' => 'Kosovu Polju',
        'Leposaviq' => 'Leposaviću', 'Vushtrri' => 'Vučitrnu', 'Zubin Potok' => 'Zubinom Potoku', 'Skenderaj' => 'Srbici',
        'Istog' => 'Istoku', 'Klinë' => 'Klini', 'Deçan' => 'Dečanima',
        'Dragash' => 'Dragašu', 'Suharekë' => 'Suvoj Reci',
        'Kaçanik' => 'Kačaniku', 'Shtërpcë' => 'Štrpcu',
        'Kamenicë' => 'Kamenici', 'Viti' => 'Vitini', 'Novobërdë' => 'Novom Brdu',
        'Malishevë' => 'Mališevu', 'Rahovec' => 'Orahovcu',
    ];

    /** @var array<string, string> */
    private const NAMES_SR = [
        'Dhoma e Posaçme' => 'Posebna komora',
        'Divizioni në Mitrovicë' => 'Odeljenje u Mitrovici',
        'Dhoma e Shkallës së Parë' => 'Prvostepeno veće',
        'Dhoma e Shkallës së Dytë' => 'Drugostepeno veće',
        'Departamenti i Përgjithshëm' => 'Opšte odeljenje',
        'Departamenti për të Mitur' => 'Odeljenje za maloletnike',
        'Departamenti për Krime të Rënda' => 'Odeljenje za teška krivična dela',
        'Departamenti Special' => 'Specijalno odeljenje',
        'Departamenti për Çështje Ekonomike' => 'Odeljenje za privredna pitanja',
        'Departamenti për Çështje Administrative' => 'Odeljenje za upravna pitanja',
        'Divizioni Civil' => 'Građanski odsek',
        'Divizioni Penal' => 'Krivični odsek',
        'Divizioni për Kundërvajtje' => 'Prekršajni odsek',
        'Divizioni Administrativ' => 'Upravni odsek',
        'Divizioni Fiskal' => 'Fiskalni odsek',
    ];

    /**
     * Branches that were seeded under another name of the same town: old Albanian name => new Albanian name.
     *
     * @var array<string, string>
     */
    private const RENAMED_BRANCHES = [
        'Dega në Drenas' => 'Dega në Gllogoc',
    ];

    /**
     * The other courts: code => [name (sq), name (en), level, [chamber or division (sq) => (en)]].
     *
     * @var array<string, array{0: string, 1: string, 2: CourtLevel, 3: array<string, string>}>
     */
    private const OTHER_COURTS = [
        'GJS' => ['Gjykata Supreme', 'Supreme Court', CourtLevel::Supreme, ['Dhoma e Posaçme' => 'Special Chamber']],
        'GJA' => ['Gjykata e Apelit', 'Court of Appeals', CourtLevel::Appeal, ['Divizioni në Mitrovicë' => 'Division in Mitrovica']],
        'GJK' => ['Gjykata Komerciale', 'Commercial Court', CourtLevel::Commercial, ['Dhoma e Shkallës së Parë' => 'First Instance Chamber', 'Dhoma e Shkallës së Dytë' => 'Second Instance Chamber']],
        'GJAD' => ['Gjykata Administrative', 'Administrative Court', CourtLevel::Administrative, []],
    ];

    /**
     * Departments: code => [name (sq), name (en), kinds of case, [division (sq), division (en), kinds of case]…].
     * The kinds decide which departments and divisions the case form offers for a criminal, civil,
     * administrative or commercial case; they are set once and can be changed in the staff panel.
     *
     * @var array<string, array{0: string, 1: string, 2: list<CaseCategory>, 3: list<array{0: string, 1: string, 2: list<CaseCategory>}>}>
     */
    private const DEPARTMENTS = [
        'GEN' => ['Departamenti i Përgjithshëm', 'General Department', [CaseCategory::Criminal, CaseCategory::Civil], [
            ['Divizioni Civil', 'Civil Division', [CaseCategory::Civil]],
            ['Divizioni Penal', 'Criminal Division', [CaseCategory::Criminal]],
            ['Divizioni për Kundërvajtje', 'Minor Offences Division', [CaseCategory::Criminal]],
        ]],
        'JUV' => ['Departamenti për të Mitur', 'Juvenile Department', [CaseCategory::Criminal], []],
        'SER' => ['Departamenti për Krime të Rënda', 'Serious Crimes Department', [CaseCategory::Criminal], []],
        'SPE' => ['Departamenti Special', 'Special Department', [CaseCategory::Criminal], []],
        // Kept for older cases: these matters are now heard by the Commercial Court and the Administrative Court.
        'COM' => ['Departamenti për Çështje Ekonomike', 'Department for Commercial Matters', [CaseCategory::Commercial], []],
        'ADM' => ['Departamenti për Çështje Administrative', 'Department for Administrative Matters', [CaseCategory::Administrative], []],
    ];

    /**
     * Divisions outside any department: the Administrative Court has no departments, only these two divisions
     * (the old platform's "Divizioni" list for administrative cases).
     *
     * @var list<array{0: string, 1: string, 2: list<CaseCategory>}>
     */
    private const DIVISIONS_WITHOUT_DEPARTMENT = [
        ['Divizioni Administrativ', 'Administrative Division', [CaseCategory::Administrative]],
        ['Divizioni Fiskal', 'Fiscal Division', [CaseCategory::Administrative]],
    ];

    /** Departments that no longer exist: created inactive, so new cases cannot choose them; older cases keep them. */
    public const FORMER_DEPARTMENTS = ['COM', 'ADM'];

    /** Departments of the Basic Court of Prishtina (the only one with the Special Department). */
    private const PRISHTINA_DEPARTMENTS = ['GEN', 'JUV', 'SER', 'SPE'];

    /** Departments of the other six basic courts. */
    private const BASIC_COURT_DEPARTMENTS = ['GEN', 'JUV', 'SER'];

    /** Departments of every branch of a basic court. */
    private const BRANCH_DEPARTMENTS = ['GEN'];

    public function sync(): void
    {
        $departments = $this->departments();

        foreach (self::BASIC_COURTS as $code => [$sq, $en, $city, $branches]) {
            $court = $this->upsert(Court::class, ['code' => $code], [
                'name_sq' => "Gjykata Themelore e {$sq}",
                'name_en' => "Basic Court of {$en}",
                'name_sr' => self::COURTS_SR[$code],
                'level' => CourtLevel::Basic,
                'city' => $city,
            ]);

            $this->attachDepartments($court, $departments, $code === 'GJTH-PR' ? self::PRISHTINA_DEPARTMENTS : self::BASIC_COURT_DEPARTMENTS);
            $this->renameBranches($court);

            foreach ($branches as $branchSq => $branchEn) {
                $branch = $this->upsert(CourtBranch::class, ['court_id' => $court->id, 'name_sq' => "Dega në {$branchSq}"], [
                    'name_en' => "{$branchEn} branch",
                    'name_sr' => 'Ogranak u '.self::TOWNS_SR[$branchSq],
                    'city' => $branchSq,
                ]);

                $this->attachDepartments($branch, $departments, self::BRANCH_DEPARTMENTS);
            }
        }

        foreach (self::OTHER_COURTS as $code => [$sq, $en, $level, $chambers]) {
            $court = $this->upsert(Court::class, ['code' => $code], [
                'name_sq' => $sq,
                'name_en' => $en,
                'name_sr' => self::COURTS_SR[$code],
                'level' => $level,
                'city' => 'Prishtina',
            ]);

            foreach ($chambers as $chamberSq => $chamberEn) {
                // No city: a chamber is not a place, and the legacy importer recognises branches by their town.
                $this->upsert(CourtBranch::class, ['court_id' => $court->id, 'name_sq' => $chamberSq], [
                    'name_en' => $chamberEn,
                    'name_sr' => self::NAMES_SR[$chamberSq],
                ]);
            }
        }
    }

    /**
     * @return array<string, Department> by code
     */
    private function departments(): array
    {
        $departments = [];

        foreach (self::DEPARTMENTS as $code => [$sq, $en, $categories, $divisions]) {
            $department = $this->upsert(Department::class, ['code' => $code], ['name_sq' => $sq, 'name_en' => $en, 'name_sr' => self::NAMES_SR[$sq]], active: ! in_array($code, self::FORMER_DEPARTMENTS, true));
            $this->assignCategories($department, $categories);

            foreach ($divisions as [$divisionSq, $divisionEn, $divisionCategories]) {
                $division = $this->upsert(Division::class, ['department_id' => $department->id, 'name_sq' => $divisionSq], ['name_en' => $divisionEn, 'name_sr' => self::NAMES_SR[$divisionSq]]);
                $this->assignCategories($division, $divisionCategories);
            }

            $departments[$code] = $department;
        }

        foreach (self::DIVISIONS_WITHOUT_DEPARTMENT as [$divisionSq, $divisionEn, $divisionCategories]) {
            $division = $this->upsert(Division::class, ['department_id' => null, 'name_sq' => $divisionSq], ['name_en' => $divisionEn, 'name_sr' => self::NAMES_SR[$divisionSq]]);
            $this->assignCategories($division, $divisionCategories);
        }

        return $departments;
    }

    /**
     * Sets the departments of a court or branch that has none yet (a list edited in the staff panel is kept).
     *
     * @param  array<string, Department>  $departments
     * @param  list<string>  $codes
     */
    private function attachDepartments(Court|CourtBranch $owner, array $departments, array $codes): void
    {
        if ($owner->departments()->exists()) {
            return;
        }

        $owner->departments()->attach(array_map(fn (string $code): int => $departments[$code]->id, $codes));
    }

    /**
     * Sets the kinds of case a department or division hears, unless they were already set (in the staff panel).
     *
     * @param  list<CaseCategory>  $categories
     */
    private function assignCategories(Department|Division $record, array $categories): void
    {
        // Older migrations run the sync before the column exists.
        if ($record->case_categories !== null || ! Schema::hasColumn($record->getTable(), 'case_categories')) {
            return;
        }

        $record->case_categories = array_map(fn (CaseCategory $category): string => $category->value, $categories);
        $record->save();
    }

    private function renameBranches(Court $court): void
    {
        foreach (self::RENAMED_BRANCHES as $old => $new) {
            $branch = CourtBranch::withTrashed()->where('court_id', $court->id)->where('name_sq', $old)->first();

            if ($branch === null || CourtBranch::withTrashed()->where('court_id', $court->id)->where('name_sq', $new)->exists()) {
                continue;
            }

            $branch->update(['name_sq' => $new]);
        }
    }

    /**
     * @template T of ReferenceModel
     *
     * @param  class-string<T>  $model
     * @param  array<string, mixed>  $match
     * @param  array<string, mixed>  $values
     * @return T
     */
    private function upsert(string $model, array $match, array $values, bool $active = true): ReferenceModel
    {
        /** @var T $record */
        $record = $model::withTrashed()->firstOrNew($match);
        $record->fill($values);

        if (! $record->exists) {
            $record->is_active = $active;
        }

        $record->save();

        return $record;
    }
}
