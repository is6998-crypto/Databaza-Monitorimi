<?php

use App\Models\Reference\ReferenceModel;
use App\Services\Reference\CourtStructure;
use App\Services\Reference\DisputeTypes;
use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Civil, commercial and administrative cases follow the criminal pattern (docs/DECISIONS.md): each fact is entered
 * once. Dates of the court procedure become stages, the type and representation of the plaintiff and respondent
 * move to each party, the respondent body becomes a list of institutions and the dispute type a list per kind of
 * case. Values already recorded are moved before the old columns are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createReferenceTables();

        Schema::table('case_parties', function (Blueprint $table): void {
            $table->string('party_type', 24)->nullable()->after('role');
            $table->jsonb('representation')->nullable()->after('party_type');
        });

        Schema::table('case_stages', function (Blueprint $table): void {
            $table->string('decision_form', 16)->nullable()->after('outcome');
            $table->jsonb('decision_kinds')->nullable()->after('decision_form');
            $table->string('remedy', 32)->nullable()->after('decision_kinds');
            $table->foreignId('court_id')->nullable()->after('remedy')->constrained('courts');
            $table->foreignId('court_branch_id')->nullable()->after('court_id')->constrained('court_branches');
        });

        Schema::table('civil_case_details', function (Blueprint $table): void {
            $table->string('liability', 24)->nullable()->after('case_id');
            $table->foreignId('dispute_type_id')->nullable()->after('liability')->constrained('dispute_types');
        });

        Schema::table('administrative_case_details', function (Blueprint $table): void {
            $table->foreignId('institution_id')->nullable()->after('case_id')->constrained('institutions');
            $table->string('legal_remedy', 16)->nullable()->after('decision_received_date');
        });

        ReferenceModel::forgetKnownColumns();
        app(DisputeTypes::class)->sync();
        app(CourtStructure::class)->sync();

        $this->moveCivilDetails();
        $this->moveAdministrativeDetails();

        Schema::table('civil_case_details', function (Blueprint $table): void {
            $table->dropColumn(['claim_type', 'filed_date', 'plaintiff_type', 'respondent_type', 'representation', 'outcome', 'decision_date']);
        });

        Schema::table('administrative_case_details', function (Blueprint $table): void {
            $table->dropColumn(['legal_remedy_type', 'conflict_filed', 'conflict_filed_date', 'plaintiff_type', 'respondent_body', 'representation', 'first_review_date', 'last_review_date']);
        });

        $this->grantPermissions();
    }

    public function down(): void
    {
        Schema::table('administrative_case_details', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropColumn('legal_remedy');
            $table->string('legal_remedy_type', 24)->nullable();
            $table->boolean('conflict_filed')->default(false);
            $table->date('conflict_filed_date')->nullable();
            $table->string('plaintiff_type', 24)->nullable();
            $table->string('respondent_body')->nullable();
            $table->string('representation', 24)->nullable();
            $table->date('first_review_date')->nullable();
            $table->date('last_review_date')->nullable();
        });

        DB::statement('ALTER TABLE administrative_case_details ALTER COLUMN first_instance_decision TYPE text');

        Schema::table('civil_case_details', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('dispute_type_id');
            $table->dropColumn('liability');
            $table->string('claim_type', 24)->nullable();
            $table->date('filed_date')->nullable();
            $table->string('plaintiff_type', 24)->nullable();
            $table->string('respondent_type', 24)->nullable();
            $table->string('representation', 24)->nullable();
            $table->string('outcome', 24)->nullable();
            $table->date('decision_date')->nullable();
        });

        Schema::table('case_stages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('court_branch_id');
            $table->dropConstrainedForeignId('court_id');
            $table->dropColumn(['decision_form', 'decision_kinds', 'remedy']);
        });

        Schema::table('case_parties', function (Blueprint $table): void {
            $table->dropColumn(['party_type', 'representation']);
        });

        Schema::dropIfExists('dispute_types');
        Schema::dropIfExists('institutions');
    }

    private function createReferenceTables(): void
    {
        foreach (['institutions', 'dispute_types'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $table->id();
                $table->string('name_sq');
                $table->string('name_en')->nullable();
                $table->string('name_sr')->nullable();

                if ($name === 'dispute_types') {
                    $table->string('code', 32)->nullable()->unique();
                    $table->jsonb('case_categories')->nullable();
                }

                $table->boolean('is_active')->default(true)->index();
                $table->string('legacy_id')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Civil and commercial details: the filing date and the decision become stages, the plaintiff and respondent
     * types and the representation go to the parties, the claim type becomes a dispute type.
     */
    private function moveCivilDetails(): void
    {
        $types = DB::table('dispute_types')->whereNotNull('code')->pluck('id', 'code');
        $outcomes = ['granted' => 'approved', 'rejected' => 'rejected', 'partially_granted' => 'partially_approved', 'settled' => 'settled', 'withdrawn' => 'withdrawn'];

        foreach (DB::table('civil_case_details')->orderBy('id')->cursor() as $details) {
            if ($details->claim_type !== null && isset($types[$details->claim_type])) {
                DB::table('civil_case_details')->where('id', $details->id)->update(['dispute_type_id' => $types[$details->claim_type]]);
            }

            $this->addStage($details->case_id, 'civil_lawsuit_filed', $details->filed_date);
            $this->addStage($details->case_id, 'civil_decision_announced', $details->decision_date, $outcomes[$details->outcome] ?? null);

            $this->setPartyType($details->case_id, 'plaintiff', $details->plaintiff_type);
            $this->setPartyType($details->case_id, 'respondent', $details->respondent_type);
            $this->setRepresentation($details->case_id, ['plaintiff', 'respondent'], $details->representation);
        }
    }

    /**
     * Administrative details: the first-instance decision becomes a list, the remedy says what was filed (its
     * target follows from that decision), the filing in court becomes a stage, the respondent body an institution.
     * The review dates are read from the hearings, so they go.
     */
    private function moveAdministrativeDetails(): void
    {
        $institutions = [];

        foreach (DB::table('administrative_case_details')->orderBy('id')->cursor() as $details) {
            $decision = $this->administrativeDecision($details->first_instance_decision);

            if ($decision === null && $details->legal_remedy_type === 'against_silence') {
                $decision = 'no_decision';
            }

            $name = trim((string) $details->respondent_body);
            $institutionId = null;

            if ($name !== '') {
                $key = Str::lower(Str::ascii($name));
                $institutionId = $institutions[$key] ??= DB::table('institutions')->insertGetId(['name_sq' => Str::limit($name, 250, ''), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }

            DB::table('administrative_case_details')->where('id', $details->id)->update([
                'first_instance_decision' => $decision,
                'legal_remedy' => match ($details->legal_remedy_type) {
                    'against_decision', 'against_silence' => 'appeal',
                    'none' => 'none',
                    default => null,
                },
                'institution_id' => $institutionId,
            ]);

            if ((bool) $details->conflict_filed || $details->conflict_filed_date !== null) {
                $this->addStage($details->case_id, 'admin_lawsuit_filed', $details->conflict_filed_date);
            }

            $this->setPartyType($details->case_id, 'plaintiff', $details->plaintiff_type);
            $this->setRepresentation($details->case_id, ['plaintiff'], $details->representation);
        }

        DB::statement('ALTER TABLE administrative_case_details ALTER COLUMN first_instance_decision TYPE varchar(24)');
    }

    /**
     * The free-text first-instance decision as one of the listed answers (anything else is cleared).
     */
    private function administrativeDecision(?string $text): ?string
    {
        $text = Str::lower(Str::ascii(trim((string) $text)));

        return match (true) {
            $text === '' => null,
            in_array($text, ['approved', 'partially_approved', 'rejected', 'annulled', 'no_decision'], true) => $text,
            str_contains($text, 'pjes') => 'partially_approved',
            str_starts_with($text, 'aprov') => 'approved',
            str_starts_with($text, 'refuz') => 'rejected',
            str_starts_with($text, 'anul') => 'annulled',
            str_contains($text, 'heshtj') => 'no_decision',
            default => null,
        };
    }

    private function addStage(int $caseId, string $stage, ?string $date, ?string $outcome = null): void
    {
        if (($date === null && $outcome === null) || DB::table('case_stages')->where('case_id', $caseId)->where('stage', $stage)->exists()) {
            return;
        }

        DB::table('case_stages')->insert([
            'case_id' => $caseId,
            'stage' => $stage,
            'date' => $date,
            'outcome' => $outcome,
            'is_direct_indictment' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function setPartyType(int $caseId, string $role, ?string $type): void
    {
        if (! in_array($type, ['natural_person', 'legal_person', 'ngo', 'ombudsperson'], true)) {
            return;
        }

        DB::table('case_parties')->where('case_id', $caseId)->where('role', $role)->whereNull('party_type')->update(['party_type' => $type]);
    }

    /**
     * @param  list<string>  $roles
     */
    private function setRepresentation(int $caseId, array $roles, ?string $representation): void
    {
        $value = match ($representation) {
            'self', 'lawyer' => $representation,
            'none' => 'self',
            'ngo', 'ombudsperson' => 'other',
            default => null,
        };

        if ($value === null) {
            return;
        }

        DB::table('case_parties')->where('case_id', $caseId)->whereIn('role', $roles)->whereNull('representation')->update(['representation' => json_encode([$value])]);
    }

    /**
     * An existing installation is not re-seeded: create the new permissions and grant them as the default matrix says.
     */
    private function grantPermissions(): void
    {
        if (! Schema::hasTable('roles') || ! Role::query()->exists()) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $names = Permissions::for(Permissions::CRUD, ['Institution', 'DisputeType']);

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (Permissions::matrix() as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
            $grant = array_values(array_intersect($names, $permissions));

            if ($role !== null && $grant !== []) {
                $role->givePermissionTo($grant);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
