<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Journal d'audit : les anciennes entrées désignaient l'élément par un numéro interne (« Recette #38 », « Pénalité #8 »,
 * « Utilisateur #7 »), illisible pour qui consulte le journal. On les remplace par un libellé parlant tant que
 * l'élément existe encore. Les entrées dont l'élément a disparu gardent leur numéro. Sans effet si relancée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('audit_logs')) return;
        $d = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '?';
        $immat = fn($id) => $id ? (DB::table('vehicules')->where('id', $id)->value('immatriculation') ?? '?') : '?';

        $lib = [
            'Recette' => function ($id) use ($d, $immat) {
                $r = DB::table((new \App\Models\RecetteVehicule)->getTable())->find($id);
                return $r ? "Recette du {$d($r->date)} — " . ($r->chauffeur ?: '?') . " ({$immat($r->vehicule_id)})" : null;
            },
            'Pénalité' => function ($id) use ($d, $immat) {
                $p = DB::table((new \App\Models\Penalite)->getTable())->find($id);
                return $p ? "Pénalité du {$d($p->date_infraction)} — " . ($p->chauffeur ?: '?') . " ({$immat($p->vehicule_id)})" : null;
            },
            'Utilisateur' => function ($id) {
                $u = \App\Models\User::find($id);
                return $u?->nomComplet();
            },
            'Chauffeur' => function ($id) {
                $c = DB::table('chauffeurs')->find($id);
                return $c ? trim("{$c->prenom} {$c->nom}") : null;
            },
            'Maintenance' => function ($id) use ($immat) {
                $m = \App\Models\MaintenancePreventive::find($id);
                return $m ? $m->typeLabel() . " — {$immat($m->vehicule_id)}" : null;
            },
            'Recouvrement' => function ($id) use ($d) {
                $r = DB::table((new \App\Models\Recouvrement)->getTable())->find($id);
                return $r ? 'Recouvrement — ' . ($r->chauffeur_nom ?: '?') . ($r->date_recette ? " (recette du {$d($r->date_recette)})" : '') : null;
            },
            'Versement' => function ($id) use ($d) {
                $v = DB::table((new \App\Models\VersementRecouvrement)->getTable())->find($id);
                $r = $v ? DB::table((new \App\Models\Recouvrement)->getTable())->find($v->recouvrement_id) : null;
                return $r ? 'Recouvrement — ' . ($r->chauffeur_nom ?: '?') . ($r->date_recette ? " (recette du {$d($r->date_recette)})" : '') : null;
            },
            'Dépense' => function ($id) use ($d) {
                $x = \App\Models\Depense::find($id);
                return $x ? $x->typeLibelle() . " du {$d($x->date_depense)}" : null;
            },
            'Ressource' => function ($id) use ($d) {
                $x = \App\Models\AutreRessource::find($id);
                return $x ? $x->typeLibelle() . " du {$d($x->date_ressource)}" : null;
            },
            'Emprunt' => function ($id) {
                $p = DB::table((new \App\Models\Emprunt)->getTable())->where('id', $id)->value('preteur');
                return $p ? "Emprunt auprès de {$p}" : null;
            },
            'Prêt' => function ($id) {
                $b = DB::table((new \App\Models\PretAccorde)->getTable())->where('id', $id)->value('beneficiaire');
                return $b ? "Prêt à {$b}" : null;
            },
        ];

        DB::table('audit_logs')->where('cible', 'regexp', '^[^ ]+ #[0-9]+$')->orderBy('id')->get()->each(function ($l) use ($lib) {
            [$type, $id] = explode(' #', $l->cible, 2);
            if (!isset($lib[$type])) return;
            try {
                $nouveau = $lib[$type]((int) $id);
            } catch (\Throwable) {
                return;
            }
            $maj = [];
            if ($nouveau) $maj['cible'] = mb_substr($nouveau, 0, 100);
            // Ancienne annulation de recouvrement : la fiche du chauffeur avait été écrite en JSON brut
            if ($type === 'Recouvrement' && $l->details && str_contains($l->details, 'Chauffeur: {')) {
                $maj['details'] = preg_replace('/Chauffeur: \{.*?\}, /s', '', $l->details);
            }
            if ($maj) DB::table('audit_logs')->where('id', $l->id)->update($maj);
        });
    }

    public function down(): void
    {
        // Libellés seulement : rien à défaire
    }
};
