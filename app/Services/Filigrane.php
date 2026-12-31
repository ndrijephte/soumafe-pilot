<?php
namespace App\Services;

/**
 * Filigrane de tous les rapports du système : la marque déposée SOUMAFÊ (logo bleu), au centre de chaque page,
 * au premier plan et très légère (opacité 9 %), pour signer le document sans gêner la lecture.
 * Utilisé par les PDF générés (dompdf), les versions imprimables (comptes rendus, reporting) et les documents Word.
 * L'image est préparée une fois (recadrée, réduite à 480 px, fond transparent, opacité appliquée) puis mise en cache.
 */
class Filigrane
{
    /** Image prête (data URI), à poser dans une page HTML ou un PDF. */
    public static function dataUri(): ?string
    {
        $f = self::fichier();
        return $f ? 'data:image/png;base64,' . base64_encode(file_get_contents($f)) : null;
    }

    /** Proportions de l'image (hauteur / largeur), pour la dimensionner dans Word. */
    public static function ratio(): float
    {
        $f = self::fichier();
        $t = $f ? @getimagesize($f) : false;
        return $t && $t[0] ? $t[1] / $t[0] : 1.3;
    }

    /** Chemin de l'image préparée (null si le logo ou GD manque). */
    public static function fichier(): ?string
    {
        $src = public_path('images/logo_blue_unik.png');
        if (!is_file($src) || !function_exists('imagecreatefrompng')) return null;
        $dir = storage_path('app/dompdf-fonts');
        $cache = $dir . '/filigrane_v5_' . filemtime($src) . '.png';
        if (!is_file($cache)) {
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $img = @imagecreatefrompng($src);
            if (!$img) return null;
            // Marges blanches retirées : on ne garde que le cadre du logo
            $W = imagesx($img); $H = imagesy($img);
            $encre = function ($c) { $a = ($c >> 24) & 0x7F; return $a < 120 && min(($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF) < 235; };
            [$x0, $y0, $x1, $y1] = [$W, $H, 0, 0];
            for ($y = 0; $y < $H; $y += 2) for ($x = 0; $x < $W; $x += 2) {
                if ($encre(imagecolorat($img, $x, $y))) { $x0 = min($x0, $x); $y0 = min($y0, $y); $x1 = max($x1, $x); $y1 = max($y1, $y); }
            }
            if ($x1 <= $x0) [$x0, $y0, $x1, $y1] = [0, 0, $W - 1, $H - 1];
            $l = 480; $h = (int) round(($y1 - $y0 + 1) * $l / ($x1 - $x0 + 1));
            $res = imagecreatetruecolor($l, $h);
            imagealphablending($res, false); imagesavealpha($res, true);
            imagefill($res, 0, 0, imagecolorallocatealpha($res, 255, 255, 255, 127));
            imagecopyresampled($res, $img, 0, 0, $x0, $y0, $l, $h, $x1 - $x0 + 1, $y1 - $y0 + 1);
            // Bleu du logo conservé, fond blanc rendu transparent, opacité 9 % (alpha GD : 0 opaque → 127 transparent)
            for ($x = 0; $x < $l; $x++) for ($y = 0; $y < $h; $y++) {
                $c = imagecolorat($res, $x, $y);
                $a = ($c >> 24) & 0x7F;
                if ($a === 127) continue;
                [$r, $g, $b] = [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
                $couv = (255 - min($r, $g, $b)) / 255; // part d'encre : 0 sur le blanc pur
                $op = (127 - $a) / 127 * min(1, $couv * 1.15) * 0.09;
                imagesetpixel($res, $x, $y, imagecolorallocatealpha($res, 0, 141, 210, 127 - (int) round(127 * $op)));
            }
            imagepng($res, $cache, 9);
            foreach (glob($dir . '/filigrane_*.png') as $ancien) if ($ancien !== $cache) @unlink($ancien);
        }
        return $cache;
    }

}
