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

// Échéances & urgences : rappels J-7, J-3, J-1, jour J et escalade des dépassements
Schedule::command('soumafe:rappels-echeances')->dailyAt('07:30');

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

// Remise à zéro : retire des dossiers du parc les documents dont le fichier est illisible (absent, vide, endommagé).
// Retrait logique (fiche conservée en corbeille), journalisé. Demande confirmation, sauf avec --force.
Illuminate\Support\Facades\Artisan::command('parc:retirer-documents-illisibles {--force : sans demande de confirmation}', function () {
    $illisibles = App\Models\Document::with('documentable')->get()
        ->map(fn($d) => ['doc' => $d, 'raison' => $d->defautFichier()])->filter(fn($x) => $x['raison'] !== null)->values();
    $total = App\Models\Document::count();
    $this->info($total . ' document(s) en place, ' . $illisibles->count() . ' illisible(s).');
    if ($illisibles->isEmpty()) { $this->info('Rien à retirer.'); return; }
    $this->table(['id', 'dossier', 'libellé', 'problème'], $illisibles->map(fn($x) => [
        $x['doc']->id, mb_strimwidth(App\Models\Document::libelleObjet($x['doc']->documentable), 0, 40, '…'),
        mb_strimwidth((string) $x['doc']->libelle, 0, 40, '…'), $x['raison'],
    ])->all());
    if (!$this->option('force') && !$this->confirm('Retirer ces ' . $illisibles->count() . ' document(s) des dossiers du parc ?')) { $this->warn('Annulé.'); return; }
    Illuminate\Support\Facades\DB::transaction(function () use ($illisibles) {
        foreach ($illisibles as $x) {
            $d = $x['doc'];
            $motif = 'Remise à zéro des fichiers illisibles : ' . $x['raison'];
            $d->update(['motif_suppression' => $motif]);
            $d->delete();
            App\Models\AuditLog::log('suppression', 'document_parc', App\Models\Document::libelleObjet($d->documentable),
                $d->categorieLibelle() . ' : ' . $d->libelle . ' (' . $d->nom_original . ') — ' . $motif);
        }
    });
    $this->info($illisibles->count() . ' document(s) retiré(s). Restant : ' . App\Models\Document::count() . ' document(s), tous lisibles.');
})->purpose('Retire des dossiers du parc les documents dont le fichier est absent, vide ou endommagé');
