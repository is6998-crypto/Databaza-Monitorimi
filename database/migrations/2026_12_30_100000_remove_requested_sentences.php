<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The monitoring team no longer records the sentence the prosecutor asked for: a sentence is the one the court
 * imposed. The requested sentences already recorded are deleted (the team chose deletion over hiding them), the
 * deletion is written to the audit log with the number of rows, and the kind column goes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $deleted = DB::table('sentences')->where('kind', 'requested')->delete();

        if ($deleted > 0) {
            activity('data')
                ->event('deleted')
                ->withProperties(['table' => 'sentences', 'kind' => 'requested', 'rows' => $deleted])
                ->log('Sentences requested by the prosecutor removed from the platform');
        }

        Schema::table('sentences', function (Blueprint $table): void {
            $table->dropUnique(['case_party_id', 'kind', 'instance']);
            $table->dropColumn('kind');
            $table->unique(['case_party_id', 'instance']);
        });
    }

    /**
     * Brings the column back; the deleted requested sentences cannot be restored.
     */
    public function down(): void
    {
        Schema::table('sentences', function (Blueprint $table): void {
            $table->dropUnique(['case_party_id', 'instance']);
            $table->string('kind', 16)->default('imposed');
            $table->unique(['case_party_id', 'kind', 'instance']);
        });
    }
};
