<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Droits de visualisation des ressources, gérés par le pilote, pour tous les documents :
 * déposés (ressources_documentaires) et produits dans la solution (comptes rendus validés).
 * - accès au module par rôle (roles.acces_ressources) et exception par personne (users.acces_ressources, null = selon le rôle) ;
 * - règle de visibilité par catégorie (rôles et personnes autorisés ; aucune = tous les collaborateurs) :
 *   categories_documentaires pour les dépôts, categories_productions pour les productions internes ;
 * - verrou d'un document : « herite » (règle de sa catégorie, par défaut), « tous » ou « restreint ».
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories_documentaires') && !Schema::hasColumn('categories_documentaires', 'acces_roles')) {
            Schema::table('categories_documentaires', function (Blueprint $t) {
                $t->json('acces_roles')->nullable()->after('libelle');
                $t->json('acces_users')->nullable()->after('acces_roles');
            });
        }
        if (!Schema::hasTable('categories_productions')) {
            Schema::create('categories_productions', function (Blueprint $t) {
                $t->id();
                $t->string('libelle', 80)->unique();
                $t->json('acces_roles')->nullable();
                $t->json('acces_users')->nullable();
                $t->timestamps();
            });
            foreach (['Compte rendu de réunion', 'Rapport de review'] as $l) DB::table('categories_productions')->insert(['libelle' => $l, 'created_at' => now(), 'updated_at' => now()]);
        }
        if (!Schema::hasColumn('roles', 'acces_ressources')) {
            Schema::table('roles', fn(Blueprint $t) => $t->boolean('acces_ressources')->default(true)->after('systeme'));
        }
        if (!Schema::hasColumn('users', 'acces_ressources')) {
            Schema::table('users', fn(Blueprint $t) => $t->boolean('acces_ressources')->nullable());
        }
        if (Schema::hasTable('ressources_documentaires')) {
            Schema::table('ressources_documentaires', fn(Blueprint $t) => $t->string('acces', 10)->default('herite')->change());
            // « Tous » était le choix par défaut du déposant : ces documents suivent désormais la règle de leur catégorie
            DB::table('ressources_documentaires')->where('acces', 'tous')->update(['acces' => 'herite']);
        }
        if (!Schema::hasColumn('comptes_rendus', 'acces')) {
            Schema::table('comptes_rendus', function (Blueprint $t) {
                $t->string('acces', 10)->default('herite');
                $t->json('acces_roles')->nullable();
                $t->json('acces_users')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('comptes_rendus', 'acces')) {
            Schema::table('comptes_rendus', fn(Blueprint $t) => $t->dropColumn(['acces', 'acces_roles', 'acces_users']));
        }
        if (Schema::hasTable('ressources_documentaires')) {
            DB::table('ressources_documentaires')->where('acces', 'herite')->update(['acces' => 'tous']);
            Schema::table('ressources_documentaires', fn(Blueprint $t) => $t->string('acces', 10)->default('tous')->change());
        }
        if (Schema::hasColumn('users', 'acces_ressources')) Schema::table('users', fn(Blueprint $t) => $t->dropColumn('acces_ressources'));
        if (Schema::hasColumn('roles', 'acces_ressources')) Schema::table('roles', fn(Blueprint $t) => $t->dropColumn('acces_ressources'));
        Schema::dropIfExists('categories_productions');
        if (Schema::hasColumn('categories_documentaires', 'acces_roles')) {
            Schema::table('categories_documentaires', fn(Blueprint $t) => $t->dropColumn(['acces_roles', 'acces_users']));
        }
    }
};
