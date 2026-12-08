<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Centre de ressources : chaque document peut être verrouillé. « tous » = visible par tous les collaborateurs ;
 * « restreint » = visible seulement par les rôles et les personnes choisis (plus le déposant et les administrateurs).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ressources_documentaires') || Schema::hasColumn('ressources_documentaires', 'acces')) return;
        Schema::table('ressources_documentaires', function (Blueprint $t) {
            $t->string('acces', 10)->default('tous')->after('depose_par');
            $t->json('acces_roles')->nullable()->after('acces');
            $t->json('acces_users')->nullable()->after('acces_roles');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('ressources_documentaires', 'acces')) return;
        Schema::table('ressources_documentaires', function (Blueprint $t) {
            $t->dropColumn(['acces', 'acces_roles', 'acces_users']);
        });
    }
};
