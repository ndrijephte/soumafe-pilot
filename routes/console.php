<?php

use App\Services\CalendrierTravail;
use Illuminate\Support\Facades\Schedule;

// Heures des traitements automatiques : paramétrées dans Administration › Horaires de travail (règle en vigueur).
// Base indisponible (installation, migration) : heures par défaut.
$heure = function (string $methode, string $defaut): string {
    try { return CalendrierTravail::$methode(); } catch (\Throwable) { return $defaut; }
};

// Contrôle de saisie quotidien : détecte les jours manquants et notifie
// Tous les jours : la commande ignore elle-même les jours non travaillés (horaires paramétrables)
Schedule::command('soumafe:controle-saisie')->dailyAt($heure('heureControleSaisie', '08:00'));

// Daily Scrum : création automatique du jour selon la programmation de chaque projet
Schedule::command('scrum:daily-auto')->dailyAt($heure('heureDailyAuto', '07:00'));

// Photos du parc : prépare les versions réduites (vignette, écran) des photos déjà déposées.
// À lancer une fois après la mise en production ; les nouveaux dépôts sont préparés automatiquement.
Illuminate\Support\Facades\Artisan::command('parc:miniatures', function () {
    $photos = App\Models\Document::where('mime', 'like', 'image/%')->get();
    $this->info($photos->count() . ' photo(s) à préparer…');
    $barre = $this->output->createProgressBar($photos->count());
    foreach ($photos as $d) { App\Services\ImagesParc::preparer($d); $barre->advance(); }
    $barre->finish();
    $this->newLine();
    $this->info('Terminé : vignettes et versions écran prêtes.');
})->purpose('Prépare les versions réduites des photos du parc automobile');

// Diagnostic : documents du parc dont le fichier est absent du serveur (aperçu « fichier introuvable »)
Illuminate\Support\Facades\Artisan::command('parc:verifier-documents', function () {
    $racine = storage_path('app/private');
    $this->line('Stockage : ' . $racine . (is_dir($racine) ? (is_writable($racine) ? ' (accessible en écriture)' : ' (NON accessible en écriture)') : ' (DOSSIER ABSENT)'));
    $docs = App\Models\Document::withTrashed()->get();
    $absents = $docs->filter(fn($d) => !$d->cheminAbsolu());
    $this->info($docs->count() . ' document(s), ' . $absents->count() . ' fichier(s) introuvable(s).');
    if ($absents->isNotEmpty()) {
        $this->table(['id', 'opération', 'libellé', 'fichier attendu', 'déposé le', 'retiré'], $absents->map(fn($d) => [
            $d->id, $d->documentable_type . ' #' . $d->documentable_id, mb_strimwidth((string) $d->libelle, 0, 40, '…'),
            $d->fichier, $d->created_at?->format('d/m/Y H:i'), $d->deleted_at ? 'oui' : '',
        ])->all());
    }
})->purpose('Liste les documents du parc dont le fichier est absent du serveur');
