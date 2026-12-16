<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Échéances : qui a demandé l'action (demandeur_id, ou commanditaire en clair pour une personne externe)
 * et, pour une urgence, d'où elle vient (source : client, direction, administration…).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('echeances')) return;
        Schema::table('echeances', function (Blueprint $t) {
            if (!Schema::hasColumn('echeances', 'source')) $t->string('source', 80)->nullable()->after('niveau');
            if (!Schema::hasColumn('echeances', 'demandeur_id')) $t->foreignId('demandeur_id')->nullable()->after('responsable_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('echeances', function (Blueprint $t) {
            if (Schema::hasColumn('echeances', 'demandeur_id')) $t->dropConstrainedForeignId('demandeur_id');
            if (Schema::hasColumn('echeances', 'source')) $t->dropColumn('source');
        });
    }
};
