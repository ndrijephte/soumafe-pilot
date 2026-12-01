<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rédaction collaborative des comptes rendus (co-rédacteurs autorisés par le pilote)
 * et centre de ressources documentaires.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('compte_rendu_contributeurs')) {
            Schema::create('compte_rendu_contributeurs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('compte_rendu_id')->constrained('comptes_rendus')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->foreignId('ajoute_par')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->unique(['compte_rendu_id', 'user_id']);
            });
        }
        if (!Schema::hasColumn('comptes_rendus', 'modifie_par')) {
            Schema::table('comptes_rendus', function (Blueprint $t) {
                $t->foreignId('modifie_par')->nullable()->after('redacteur_id')->constrained('users')->nullOnDelete();
            });
        }
        // Catégories de documents : liste de choix (Administration > Listes de choix), complétable à la saisie
        if (!Schema::hasTable('categories_documentaires')) {
            Schema::create('categories_documentaires', function (Blueprint $t) {
                $t->id();
                $t->string('libelle', 80)->unique();
                $t->timestamps();
            });
            foreach (['Procédure', 'Note de service', 'Modèle', 'Rapport', 'Contrat', 'Présentation', 'Guide / manuel', 'Autre'] as $l) {
                \Illuminate\Support\Facades\DB::table('categories_documentaires')->insert(['libelle' => $l, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        if (!Schema::hasTable('ressources_documentaires')) {
            Schema::create('ressources_documentaires', function (Blueprint $t) {
                $t->id();
                $t->string('titre');
                $t->string('categorie', 60);
                $t->text('description')->nullable();
                $t->foreignId('projet_id')->nullable()->constrained('projets')->nullOnDelete();
                $t->date('date_document');
                $t->string('fichier');
                $t->string('nom_original');
                $t->string('mime', 120)->nullable();
                $t->unsignedBigInteger('taille')->default(0);
                $t->foreignId('depose_par')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->softDeletes();
                $t->index(['categorie', 'date_document']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ressources_documentaires');
        Schema::dropIfExists('categories_documentaires');
        if (Schema::hasColumn('comptes_rendus', 'modifie_par')) {
            Schema::table('comptes_rendus', function (Blueprint $t) { $t->dropConstrainedForeignId('modifie_par'); });
        }
        Schema::dropIfExists('compte_rendu_contributeurs');
    }
};
