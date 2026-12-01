<?php
namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;

/**
 * Versions réduites des photos du parc, pour un affichage rapide : la version écran de l'agrandissement (1600 px)
 * et la miniature des vignettes (400 px). L'original reste intact (téléchargement, archives).
 * La photo n'est décodée qu'une fois : la miniature est tirée de la version écran. Les versions sont produites au dépôt
 * (sinon au premier affichage) et rangées à côté des originaux.
 */
final class ImagesParc
{
    private const DISQUE = 'local';
    public const TAILLES = ['ecran' => 1600, 'mini' => 400];

    private static function chemin(Document $d, string $taille): string
    {
        return 'parc/derivees/' . $d->id . '_' . $taille . '.jpg';
    }

    /** Chemin absolu de la version demandée, produite si besoin ; null si l'image ne peut pas être réduite (on sert l'original). */
    public static function derivee(Document $d, string $taille): ?string
    {
        if (!$d->estImage() || !isset(self::TAILLES[$taille]) || !function_exists('imagecreatetruecolor')) return null;
        $disque = Storage::disk(self::DISQUE);
        if (!$disque->exists(self::chemin($d, $taille))) self::preparer($d);
        return $disque->exists(self::chemin($d, $taille)) ? $disque->path(self::chemin($d, $taille)) : null;
    }

    /** Produit les deux versions (au dépôt : le premier affichage est alors immédiat). Sans effet si elles existent déjà. */
    public static function preparer(Document $d): void
    {
        $disque = Storage::disk(self::DISQUE);
        if (!$d->estImage() || !function_exists('imagecreatetruecolor') || !$disque->exists($d->fichier)) return;
        if ($disque->exists(self::chemin($d, 'ecran')) && $disque->exists(self::chemin($d, 'mini'))) return;
        try {
            @set_time_limit(120);
            @ini_set('memory_limit', '512M'); // une photo de 12 Mpx occupe ~50 Mo une fois décodée
            $source = self::ouvrir($disque->path($d->fichier));
            if (!$source) return;
            $ecran = self::redimensionner($source, self::TAILLES['ecran']);
            imagedestroy($source);
            $disque->put(self::chemin($d, 'ecran'), self::jpeg($ecran, 84));
            $mini = self::redimensionner($ecran, self::TAILLES['mini']);
            imagedestroy($ecran);
            $disque->put(self::chemin($d, 'mini'), self::jpeg($mini, 78));
            imagedestroy($mini);
        } catch (\Throwable $e) {
            report($e); // l'original reste servi
        }
    }

    /** Image décodée et orientée d'après les données EXIF (la photo prise téléphone en main est souvent stockée couchée). */
    private static function ouvrir(string $fichier): ?\GdImage
    {
        $info = @getimagesize($fichier);
        if (!$info) return null;
        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($fichier),
            IMAGETYPE_PNG => @imagecreatefrompng($fichier),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($fichier) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($fichier),
            default => false,
        };
        if (!$img) return null;
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][(int) (@exif_read_data($fichier)['Orientation'] ?? 1)] ?? 0;
            if ($angle && ($r = imagerotate($img, $angle, 0))) { imagedestroy($img); $img = $r; }
        }
        return $img;
    }

    /** Copie réduite (côté le plus long ≤ $max), sur fond blanc pour les PNG transparents. */
    private static function redimensionner(\GdImage $img, int $max): \GdImage
    {
        $l = imagesx($img); $h = imagesy($img);
        $k = min(1, $max / max($l, $h));
        $nl = max(1, (int) round($l * $k)); $nh = max(1, (int) round($h * $k));
        $sortie = imagecreatetruecolor($nl, $nh);
        imagefill($sortie, 0, 0, imagecolorallocate($sortie, 255, 255, 255));
        imagecopyresampled($sortie, $img, 0, 0, 0, 0, $nl, $nh, $l, $h);
        return $sortie;
    }

    private static function jpeg(\GdImage $img, int $qualite): string
    {
        ob_start();
        imagejpeg($img, null, $qualite);
        return (string) ob_get_clean();
    }
}
