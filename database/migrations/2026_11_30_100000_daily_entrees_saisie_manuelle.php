<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ligne du Daily retouchée à la main : elle n'est plus resynchronisée automatiquement avec « Mes activités »
 * (le bouton « Recalculer » reste disponible pour repartir des tâches).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('daily_scrum_entrees') && !Schema::hasColumn('daily_scrum_entrees', 'saisie_manuelle')) {
            Schema::table('daily_scrum_entrees', fn(Blueprint $t) => $t->boolean('saisie_manuelle')->default(false)->after('defis'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('daily_scrum_entrees', 'saisie_manuelle')) {
            Schema::table('daily_scrum_entrees', fn(Blueprint $t) => $t->dropColumn('saisie_manuelle'));
        }
    }
};
