<?php
namespace App\Support;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Ordre des dates côté serveur : une date de fin, d'échéance ou de règlement ne précède jamais sa date de début.
 * (Côté écran, layouts/_ordre_dates grise déjà les jours interdits dans le calendrier.)
 */
final class OrdreDates
{
    /**
     * @param string|null $valeur  date contrôlée
     * @param string      $champ   nom du champ (pour placer le message sous le bon champ)
     * @param array       $debuts  [libellé => date de début] ; les dates vides sont ignorées
     */
    public static function apres(?string $valeur, string $champ, array $debuts): void
    {
        if (!$valeur) return;
        $v = Carbon::parse($valeur)->startOfDay();
        foreach ($debuts as $lib => $d) {
            if (!$d) continue;
            $d = Carbon::parse($d)->startOfDay();
            if ($v->lt($d)) throw ValidationException::withMessages([$champ => "Cette date ne peut pas précéder {$lib} ({$d->format('d/m/Y')})."]);
        }
    }
}
