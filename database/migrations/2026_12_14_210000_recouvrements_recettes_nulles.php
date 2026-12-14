<?php

use App\Models\AuditLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Recette nulle : le formulaire mettait tout l'objectif en recouvrement sans afficher le choix « Valable / Non valable ».
 * - Recouvrements jamais encaissés ni confirmés (aucune décision sur le motif), ou nés d'un jour de repos : annulés, pas supprimés.
 * - Recouvrements enregistrés sans le montant versé (affiché 0 à tort) : montant, motif et chauffeur repris de la recette.
 */
return new class extends Migration
{
    private const MOTIF = 'Recette nulle : recouvrement créé sans décision du gestionnaire';

    public function up(): void
    {
        if (!Schema::hasTable('recouvrements') || !Schema::hasTable('recettes_vehicules')) return;

        $lies = fn() => DB::table('recouvrements as rc')->join('recettes_vehicules as r', 'r.id', '=', 'rc.recette_vehicule_id')
            ->whereNull('rc.penalite_id');

        $nulles = $lies()->where('r.recette', 0)->where('rc.statut', 'actif')->where('rc.montant_recouvre', 0)
            ->where(fn($q) => $q->whereNull('r.statut_motif')->orWhere('r.motif_absence', 'jour_repos'))
            ->get(['rc.id', 'rc.recette_vehicule_id', 'rc.chauffeur_nom', 'rc.date_recette', 'rc.deficit']);
        foreach ($nulles as $n) {
            DB::table('recouvrements')->where('id', $n->id)->update([
                'statut' => 'annule', 'motif_annulation' => self::MOTIF, 'annule_par' => 'Système', 'annule_le' => now(),
            ]);
            DB::table('recettes_vehicules')->where('id', $n->recette_vehicule_id)->update(['justification_valable' => null, 'statut_motif' => null]);
            AuditLog::log('annulation', 'recouvrement',
                'Recouvrement — ' . $n->chauffeur_nom . ' (recette du ' . \Carbon\Carbon::parse($n->date_recette)->format('d/m/Y') . ')',
                'Déficit annulé : ' . AuditLog::f($n->deficit) . ' — motif : ' . self::MOTIF);
        }

        $incomplets = $lies()->where(fn($q) => $q->whereNull('rc.motif')->orWhere(fn($s) => $s->where('rc.montant_verse', 0)->where('r.recette', '>', 0)))
            ->whereRaw('rc.deficit = r.objectif - r.recette')
            ->get(['rc.id', 'rc.motif', 'rc.chauffeur_id', 'rc.chauffeur_nom', 'r.recette', 'r.motif_absence']);
        foreach ($incomplets as $i) {
            DB::table('recouvrements')->where('id', $i->id)->update([
                'montant_verse' => $i->recette,
                'motif' => $i->motif ?? $i->motif_absence,
                'chauffeur_id' => $i->chauffeur_id ?? DB::table('chauffeurs')
                    ->whereRaw("CONCAT(prenom,' ',nom) = ?", [$i->chauffeur_nom])
                    ->orWhereRaw("CONCAT(nom,' ',prenom) = ?", [$i->chauffeur_nom])->value('id'),
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('recouvrements')) return;
        DB::table('recouvrements')->where('statut', 'annule')->where('motif_annulation', self::MOTIF)
            ->update(['statut' => 'actif', 'motif_annulation' => null, 'annule_par' => null, 'annule_le' => null]);
    }
};
