<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Historique des changements de statut d'un véhicule : en service, immobilisé (hors service temporaire), hors service définitif. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('vehicule_statuts')) return;
        Schema::create('vehicule_statuts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vehicule_id')->constrained('vehicules')->cascadeOnDelete();
            $t->string('ancien', 20)->nullable();
            $t->string('nouveau', 20);
            $t->date('date_effet');
            $t->date('retour_prevu')->nullable();
            $t->string('motif', 500)->nullable();
            $t->foreignId('par_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['vehicule_id', 'date_effet']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicule_statuts');
    }
};
