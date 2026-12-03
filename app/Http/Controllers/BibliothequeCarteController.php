<?php

namespace App\Http\Controllers;

/**
 * Sert la bibliothèque de carte (Leaflet) par l'application plutôt qu'en fichier statique :
 * certains hébergements mutualisés bloquent ou ne servent pas les .js/.css déposés dans public/.
 * Fichiers dans resources/carte ; mis en cache par le navigateur (l'URL porte la version).
 */
class BibliothequeCarteController extends Controller
{
    private const FICHIERS = [
        'script' => ['leaflet.js', 'application/javascript; charset=utf-8'],
        'style'  => ['leaflet.css', 'text/css; charset=utf-8'],
    ];

    public function __invoke(string $fichier)
    {
        abort_unless(isset(self::FICHIERS[$fichier]), 404);
        [$nom, $type] = self::FICHIERS[$fichier];
        return response()->file(resource_path('carte/' . $nom), [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
