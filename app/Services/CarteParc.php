<?php
namespace App\Services;

use App\Models\LocalisationParc;
use Illuminate\Support\Collection;

/**
 * Points de la carte du parc : pannes, maintenances et pénalités de la période affichée, avec leur lieu.
 * Un lieu confirmé ou relevé au GPS est exact ; une commune seule est placée à son centre (approximatif).
 */
final class CarteParc
{
    private const STATUTS_PANNE = ['declaree' => 'Déclarée', 'en_diagnostic' => 'En diagnostic', 'en_intervention' => 'En intervention', 'cloturee' => 'Clôturée'];
    private const STATUTS_PENAL = ['non_payee' => 'Non payée', 'en_cours' => 'Paiement en cours', 'payee' => 'Payée', 'contestee' => 'Contestée'];

    /**
     * points : opérations localisées ; sansLieu : nombre d'opérations sans lieu par type ;
     * aLocaliser : opérations sans lieu (pour la liste « À traiter ») ; centres : centre des communes citées (bilan par commune).
     * @return array{points: array, sansLieu: array<string,int>, aLocaliser: array, centres: array}
     */
    public static function donnees(Collection $pannes, Collection $maintenances, Collection $penalites): array
    {
        $centres = LocalisationParc::centres();
        $points = [];
        $sansLieu = ['panne' => 0, 'maintenance' => 0, 'penalite' => 0];
        $aLocaliser = [];
        $ajouter = function (string $type, $op, array $infos) use (&$points, &$sansLieu, &$aLocaliser, $centres) {
            $loc = $op->localisation;
            $pt = $loc?->point($centres);
            if (!$pt) {
                $sansLieu[$type]++;
                $aLocaliser[] = $infos + ['type' => $type, 'id' => $op->id, 'vehicule' => $op->vehicule?->immatriculation ?? '—', 'commune' => $loc?->commune, 'sansLieu' => true];
                return;
            }
            $points[] = $infos + [
                'type' => $type, 'id' => $op->id,
                'vehicule' => $op->vehicule?->immatriculation ?? '—',
                'commune' => $loc->commune, 'repere' => $loc->repere,
                'lat' => $pt[0], 'lng' => $pt[1],
                'precis' => $loc->estPrecise(), 'confirme' => $loc->estConfirmee(),
            ];
        };

        foreach ($pannes as $p) {
            $ajouter('panne', $p, [
                'date' => $p->date_declaration?->format('Y-m-d'), 'titre' => mb_strimwidth((string) $p->description, 0, 90, '…'),
                'statut' => self::STATUTS_PANNE[$p->statut] ?? $p->statut, 'ouvert' => $p->statut !== 'cloturee', 'aTraiter' => $p->statut !== 'cloturee',
                'urgence' => $p->urgence,
                'cout' => (int) $p->cout_reel, 'delai' => $p->delai_resolution !== null ? (int) $p->delai_resolution : null,
                'detail' => 'Urgence ' . $p->urgence,
            ]);
        }
        foreach ($maintenances as $m) {
            $faite = $m->statut === 'realisee';
            // Une maintenance planifiée n'a pas encore de lieu (il se saisit à la réalisation) : à traiter si due sous 7 jours
            $due = !$faite && $m->prochaine_echeance && $m->prochaine_echeance->lte(today()->addDays(7));
            $ajouter('maintenance', $m, [
                'date' => ($faite ? $m->date_realisation : $m->prochaine_echeance)?->format('Y-m-d'), 'titre' => $m->typeLabel(),
                'statut' => $faite ? 'Réalisée' : ($due && $m->prochaine_echeance->lt(today()) ? 'En retard' : 'Planifiée'), 'ouvert' => !$faite, 'aTraiter' => $due,
                'cout' => (int) $m->cout, 'delai' => null,
                'detail' => $m->prestataire ? 'Prestataire : ' . $m->prestataire : null,
            ]);
        }
        foreach ($penalites as $pe) {
            $ajouter('penalite', $pe, [
                'date' => $pe->date_infraction?->format('Y-m-d'), 'titre' => mb_strimwidth((string) ($pe->description ?: $pe->type), 0, 90, '…'),
                'statut' => self::STATUTS_PENAL[$pe->statut] ?? $pe->statut, 'ouvert' => $pe->statut !== 'payee', 'aTraiter' => $pe->statut !== 'payee',
                'cout' => (int) $pe->montant, 'delai' => null,
                'detail' => $pe->chauffeur ? 'Chauffeur : ' . $pe->chauffeur : null,
            ]);
        }
        $cites = collect($points)->pluck('commune')->merge(collect($aLocaliser)->pluck('commune'))->filter()->map(fn($c) => mb_strtolower($c))->unique();
        return ['points' => $points, 'sansLieu' => $sansLieu, 'aLocaliser' => $aLocaliser,
            'centres' => $cites->mapWithKeys(fn($c) => isset($centres[$c]) ? [$c => $centres[$c]] : [])->all()];
    }
}
