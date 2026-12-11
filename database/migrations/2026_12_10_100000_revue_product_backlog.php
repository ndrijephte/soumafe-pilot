<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Revue du Product Backlog (état des lieux avant chaque sprint) : dernière décision prise sur la story. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_stories', function (Blueprint $t) {
            if (!Schema::hasColumn('user_stories', 'revue_le')) $t->timestamp('revue_le')->nullable();
            if (!Schema::hasColumn('user_stories', 'revue_decision')) $t->string('revue_decision', 20)->nullable();
            if (!Schema::hasColumn('user_stories', 'revue_par')) $t->foreignId('revue_par')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('user_stories', function (Blueprint $t) {
            if (Schema::hasColumn('user_stories', 'revue_par')) $t->dropConstrainedForeignId('revue_par');
            $t->dropColumn(array_values(array_filter(['revue_le', 'revue_decision'], fn($c) => Schema::hasColumn('user_stories', $c))));
        });
    }
};
