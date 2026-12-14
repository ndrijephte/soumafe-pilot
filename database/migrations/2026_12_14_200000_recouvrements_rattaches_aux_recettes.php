<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un déficit refusé créait deux recouvrements : l'un sans lien avec sa recette (saisie), l'autre lié (récapitulatif).
 * Les recouvrements sans lien sont rattachés à leur recette ; les doublons jamais encaissés sont annulés, pas supprimés.
 */
return new class extends Migration
{
    private const MOTIF = 'Doublon : déficit déjà suivi par un autre recouvrement de la même recette';

    public function up(): void
    {
        if (!Schema::hasTable('recouvrements') || !Schema::hasTable('recettes_vehicules')) return;

        $orphelins = DB::table('recouvrements')->whereNull('recette_vehicule_id')->whereNull('penalite_id')
            ->where('type_recouvrement', 'recette')->whereNotIn('statut', ['annule', 'leve'])->orderBy('id')->get();

        foreach ($orphelins as $o) {
            $recettes = DB::table('recettes_vehicules')->where('vehicule_id', $o->vehicule_id)
                ->where('chauffeur', $o->chauffeur_nom)->whereDate('date', $o->date_recette)->pluck('id');
            if ($recettes->count() !== 1) continue;

            $jumeau = DB::table('recouvrements')->where('recette_vehicule_id', $recettes[0])->whereNull('penalite_id')
                ->whereNotIn('statut', ['annule', 'leve'])->first();
            if ($jumeau) {
                // Celui qui porte des versements est conservé ; si les deux en ont, on ne tranche pas
                if ($o->montant_recouvre > 0 && $jumeau->montant_recouvre > 0) continue;
                $doublon = $o->montant_recouvre > 0 ? $jumeau : $o;
                DB::table('recouvrements')->where('id', $doublon->id)->update([
                    'statut' => 'annule', 'motif_annulation' => self::MOTIF, 'annule_par' => 'Système', 'annule_le' => now(),
                ]);
            }
            DB::table('recouvrements')->where('id', $o->id)->update(['recette_vehicule_id' => $recettes[0]]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('recouvrements')) return;
        DB::table('recouvrements')->where('statut', 'annule')->where('motif_annulation', self::MOTIF)
            ->update(['statut' => 'actif', 'motif_annulation' => null, 'annule_par' => null, 'annule_le' => null]);
    }
};
