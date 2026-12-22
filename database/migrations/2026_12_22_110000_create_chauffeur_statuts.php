<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Historique du statut des chauffeurs (actif / inactif) : date, motif de fin (contrat résilié…), véhicule concerné. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chauffeur_statuts')) return;
        Schema::create('chauffeur_statuts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chauffeur_id')->constrained('chauffeurs')->cascadeOnDelete();
            $t->string('ancien', 20)->nullable();
            $t->string('nouveau', 20);
            $t->date('date_effet');
            $t->string('motif_type', 30)->nullable();
            $t->foreignId('vehicule_id')->nullable()->constrained('vehicules')->nullOnDelete();
            $t->string('motif', 500)->nullable();
            $t->string('affectations', 255)->nullable();
            $t->foreignId('par_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['chauffeur_id', 'date_effet']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chauffeur_statuts');
    }
};
