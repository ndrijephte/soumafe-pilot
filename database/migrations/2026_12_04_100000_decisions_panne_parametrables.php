<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Décisions sur panne : la liste figée du formulaire « Statuer » devient une liste du paramétrage du parc,
 * complétable depuis le formulaire (« + Autre décision… »). Le code reprend le libellé, comme stocké sur la panne.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('types_parc')) return;
        $valeurs = ['Réparer', 'Remplacer pièce', 'Sous-traitance', 'Réforme', 'Autre'];
        if (Schema::hasTable('pannes') && Schema::hasColumn('pannes', 'decision')) {
            // Décisions déjà enregistrées sur des pannes : reprises dans la liste
            foreach (DB::table('pannes')->whereNotNull('decision')->where('decision', '!=', '')->distinct()->pluck('decision') as $d) {
                if (!collect($valeurs)->contains(fn($v) => mb_strtolower($v) === mb_strtolower(trim($d)))) $valeurs[] = trim($d);
            }
        }
        $ordre = 0;
        foreach ($valeurs as $v) {
            $ordre++;
            $code = mb_substr($v, 0, 50);
            if (DB::table('types_parc')->where('categorie', 'decision_panne')->where('code', $code)->exists()) continue;
            DB::table('types_parc')->insert([
                'categorie' => 'decision_panne', 'code' => $code, 'libelle' => mb_substr($v, 0, 80),
                'actif' => true, 'ordre' => $ordre, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('types_parc')) DB::table('types_parc')->where('categorie', 'decision_panne')->delete();
    }
};
