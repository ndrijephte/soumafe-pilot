<?php
namespace App\Services;

use App\Models\{AuditLog, CommuneParc, Document, LocalisationParc};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Localisation des opérations du parc (panne, maintenance, pénalité), en deux temps :
 * 1. Déclaration : la commune (repère facultatif) quand le chauffeur ne sait pas où il est précisément,
 *    ou sa position GPS s'il en dispose.
 * 2. Confirmation : sur le terrain, le gestionnaire place le point exact (sa position, ou un clic sur la carte) et confirme.
 * Champs du formulaire : loc[etape], loc[commune], loc[repere], loc[lat], loc[lng], loc[precision], loc[source], loc[confirmer].
 */
final class LocalisationOperations
{
    public static function regles(bool $communeRequise = false): array
    {
        return [
            'loc' => 'nullable|array',
            'loc.etape' => 'nullable|in:declaration,confirmation',
            'loc.commune' => [$communeRequise ? 'required' : 'nullable', 'string', 'max:100'],
            'loc.repere' => 'nullable|string|max:255',
            'loc.lat' => 'nullable|numeric|between:-90,90|required_with:loc.lng',
            'loc.lng' => 'nullable|numeric|between:-180,180|required_with:loc.lat',
            'loc.precision' => 'nullable|integer|min:0|max:100000',
            'loc.source' => 'nullable|in:commune,gps,carte',
            'loc.confirmer' => 'nullable|boolean',
        ];
    }

    public static function messages(): array
    {
        return ['loc.commune.required' => 'Indiquez la commune.'];
    }

    /** Enregistre la localisation envoyée avec le formulaire de l'opération. Sans aucune donnée de lieu : rien. */
    public static function enregistrer(Model $op, Request $r): ?LocalisationParc
    {
        if (!Schema::hasTable('localisations_parc')) return null;
        $in = (array) $r->input('loc', []);
        $etape = ($in['etape'] ?? 'declaration') === 'confirmation' ? 'confirmation' : 'declaration';
        $commune = trim((string) ($in['commune'] ?? '')) ?: null;
        $repere = trim((string) ($in['repere'] ?? '')) ?: null;
        $aPoint = isset($in['lat'], $in['lng']) && $in['lat'] !== '' && $in['lng'] !== '';
        $loc = $op->localisation;
        if (!$loc && !$commune && !$aPoint && !$repere) return null;

        $loc ??= $op->localisation()->make(['declare_par' => $r->user()?->id, 'declare_le' => now()]);
        $avant = $loc->exists ? $loc->only(['commune', 'repere', 'latitude', 'longitude', 'source', 'confirme_le']) : null;

        if ($commune) $commune = CommuneParc::ajouter($commune)->nom; // une commune saisie à la main rejoint le référentiel
        $loc->commune = $commune ?? $loc->commune;
        $loc->repere = $repere;

        // Une déclaration modifiée ne remplace pas un point déjà confirmé sur le terrain
        $modifiablePoint = $etape === 'confirmation' || !$loc->estConfirmee();
        if ($modifiablePoint) {
            if ($aPoint) {
                $loc->latitude = round((float) $in['lat'], 7);
                $loc->longitude = round((float) $in['lng'], 7);
                $loc->precision_m = isset($in['precision']) && $in['precision'] !== '' ? (int) $in['precision'] : null;
                $loc->source = in_array($in['source'] ?? '', ['gps', 'carte'], true) ? $in['source'] : 'carte';
            } else {
                $loc->latitude = $loc->longitude = $loc->precision_m = null;
                $loc->source = 'commune';
            }
        }

        if ($etape === 'confirmation') {
            $confirmer = filter_var($in['confirmer'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if ($confirmer && !$loc->estConfirmee()) { $loc->confirme_par = $r->user()?->id; $loc->confirme_le = now(); }
            elseif ($confirmer && $loc->isDirty(['latitude', 'longitude'])) { $loc->confirme_par = $r->user()?->id; $loc->confirme_le = now(); }
            elseif (!$confirmer) { $loc->confirme_par = null; $loc->confirme_le = null; }
        }
        $loc->save();

        // Première position exacte dans une commune ajoutée à la main : elle lui sert de point central
        if ($loc->estConfirmee() && $loc->estPrecise() && $loc->commune) {
            CommuneParc::where('nom', $loc->commune)->whereNull('latitude')->update(['latitude' => $loc->latitude, 'longitude' => $loc->longitude]);
        }

        self::journaliser($op, $loc, $avant, $etape);
        return $loc;
    }

    private static function journaliser(Model $op, LocalisationParc $loc, ?array $avant, string $etape): void
    {
        $apres = $loc->only(['commune', 'repere', 'latitude', 'longitude', 'source', 'confirme_le']);
        if ($avant !== null && $avant == $apres) return;
        $desc = trim(($loc->commune ?? 'Commune non précisée') . ($loc->repere ? " — {$loc->repere}" : ''));
        $point = $loc->estPrecise()
            ? ' ; ' . ($loc->source === 'gps' ? 'position GPS' : 'point placé sur la carte') . ($loc->precision_m ? " (± {$loc->precision_m} m)" : '')
            : ' ; emplacement approximatif (commune)';
        $confirme = $etape === 'confirmation' && $loc->estConfirmee() && ($avant['confirme_le'] ?? null) != $loc->confirme_le;
        AuditLog::log($confirme ? 'confirmation_lieu' : 'localisation', Document::aliasDe($op) ?? 'parc', Document::libelleObjet($op), $desc . $point);
    }
}
