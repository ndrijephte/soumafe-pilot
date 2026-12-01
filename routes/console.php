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
