<?php
namespace App\Services;

use App\Models\{CompteRendu, User};
use Illuminate\Support\Facades\Cache;

/**
 * Rédaction à plusieurs d'un compte rendu : une seule « plume » à la fois.
 * Celui qui ouvre l'éditeur prend la plume si elle est libre ; les autres voient qui rédige et peuvent lire,
 * leur éditeur passe en rédaction dès que la plume se libère. Ainsi personne n'écrase le travail d'un autre.
 * La plume se libère quand le rédacteur quitte la page, ou d'elle-même : page fermée sans prévenir (pas de signal
 * depuis 90 s) ou rédacteur inactif depuis 5 minutes (son travail est enregistré avant).
 */
final class RedactionCollaborative
{
    private const SILENCE = 90;     // secondes sans signal : la page a été fermée
    private const INACTIVITE = 300; // secondes sans saisie : la plume peut passer à un autre

    private static function cle(CompteRendu $cr): string { return 'cr_plume_' . $cr->id; }

    /** Détenteur actuel de la plume (null si libre). */
    public static function detenteur(CompteRendu $cr): ?array
    {
        $p = Cache::get(self::cle($cr));
        if (!$p) return null;
        $t = now()->timestamp;
        if ($t - $p['vu'] > self::SILENCE || $t - $p['actif'] > self::INACTIVITE) return null;
        return $p;
    }

    /**
     * Signal de l'éditeur ouvert : garde ou prend la plume si elle est libre.
     * $actif : l'utilisateur a saisi quelque chose depuis le dernier signal.
     * @return array{plume:bool, detenteur:?array}
     */
    public static function signal(CompteRendu $cr, User $u, bool $actif = true): array
    {
        $p = self::detenteur($cr);
        $t = now()->timestamp;
        if (!$p || (int) $p['user_id'] === (int) $u->id) {
            $depuis = $p['depuis'] ?? $t;
            $dernier = $actif || !$p ? $t : $p['actif'];
            $p = ['user_id' => $u->id, 'nom' => $u->nomComplet(), 'depuis' => $depuis, 'vu' => $t, 'actif' => $dernier];
            Cache::put(self::cle($cr), $p, self::SILENCE + self::INACTIVITE);
            return ['plume' => true, 'detenteur' => self::public($p)];
        }
        return ['plume' => false, 'detenteur' => self::public($p)];
    }

    /** Qui rédige en ce moment (nom, heure de prise de la plume), sans rien changer. */
    public static function qui(CompteRendu $cr): ?array
    {
        $p = self::detenteur($cr);
        return $p ? self::public($p) : null;
    }

    /** L'éditeur se ferme : la plume est rendue. */
    public static function liberer(CompteRendu $cr, User $u): void
    {
        $p = Cache::get(self::cle($cr));
        if ($p && (int) $p['user_id'] === (int) $u->id) Cache::forget(self::cle($cr));
    }

    /** Enregistrement refusé si quelqu'un d'autre tient la plume. */
    public static function peutEnregistrer(CompteRendu $cr, User $u): bool
    {
        $p = self::detenteur($cr);
        return !$p || (int) $p['user_id'] === (int) $u->id;
    }

    private static function public(array $p): array
    {
        return ['nom' => $p['nom'], 'depuis' => date('H:i', $p['depuis']), 'user_id' => $p['user_id']];
    }
}
