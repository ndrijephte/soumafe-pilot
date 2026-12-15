<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Échéances & urgences : actions à mener avant une date limite (appel d'offres, proposition, urgence…). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('echeances', function (Blueprint $t) {
            $t->id();
            $t->string('titre', 200);
            $t->string('type', 60)->default('autre');
            $t->string('niveau', 12)->default('normal'); // normal, important, critique
            $t->text('details')->nullable();
            $t->foreignId('responsable_id')->constrained('users');
            $t->foreignId('projet_id')->nullable()->constrained('projets')->nullOnDelete();
            $t->string('commanditaire', 150)->nullable();
            $t->date('date_limite');
            $t->time('heure_limite')->nullable();
            $t->date('date_interne')->nullable();
            $t->string('statut', 12)->default('ouverte'); // ouverte, faite, abandonnee
            $t->text('motif_cloture')->nullable();
            $t->timestamp('cloture_le')->nullable();
            $t->foreignId('cloture_par')->nullable()->constrained('users')->nullOnDelete();
            $t->json('reports')->nullable();
            $t->json('rappels')->nullable();
            $t->foreignId('cree_par')->constrained('users');
            $t->timestamps();
            $t->index(['statut', 'date_limite']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('echeances');
    }
};
