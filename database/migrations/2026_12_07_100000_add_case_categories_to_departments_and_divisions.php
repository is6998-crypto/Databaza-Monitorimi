<?php

use App\Models\Reference\ReferenceModel;
use App\Services\Reference\CourtStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Departments and divisions say which kinds of case they hear (criminal, civil, administrative, commercial), so the
 * case form offers only those of the case's kind. The structure sync fills in the public structure's kinds; the
 * departments for commercial and administrative matters, which no longer exist, stop being offered for new cases.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['departments', 'divisions'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->jsonb('case_categories')->nullable();
            });
        }

        ReferenceModel::forgetKnownColumns();

        DB::table('departments')->whereIn('code', CourtStructure::FORMER_DEPARTMENTS)->update(['is_active' => false]);

        app(CourtStructure::class)->sync();
    }

    public function down(): void
    {
        foreach (['departments', 'divisions'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('case_categories');
            });
        }
    }
};
