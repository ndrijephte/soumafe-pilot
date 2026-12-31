<?php
use App\Http\Controllers\{TacheController, BlocageController, CommentaireController, SprintController, DashboardController, ArbitrageController, SaisieController, NotificationController, ProfilController, ParcController, PointageController, ObservationController, PlanningReunionController, DocumentParcController};
use App\Http\Controllers\Admin\{AuditController, UtilisateurController, PoleController, ProjetController, JourFerieController, DomaineController, ServiceController, RoleController, ProfilMesureController, TypeEvenementController, TypeBlocageController, ParcParametreController, TitrePosteController};
use App\Http\Controllers\{CompteRenduController, ExportController, ObjectifController, ProjetScrumController, ReportingController, ReportingParcController, SprintScrumController};
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

// Filigrane SOUMAFÊ de l'application : servi par l'application (même image que celle des PDF), mis en cache par le navigateur
Route::get('/marque/filigrane.png', function () {
    $f = \App\Services\Filigrane::fichier();
    abort_unless($f, 404);
    return response()->file($f, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=2592000, immutable']);
})->name('marque.filigrane');

Route::middleware(['auth'])->group(function () {
    // M1 - Tableau de bord (US-16/17/18 - aiguillage par rôle)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/performance-equipe', [DashboardController::class, 'performanceEquipe'])->name('dashboard.performance');
    Route::get('/dashboard/bloc', [DashboardController::class, 'bloc'])->name('dashboard.bloc');

    // M2 - Activités (US-06, US-07, US-08)
    Route::get('/taches', [TacheController::class, 'index'])->name('taches.index');
    Route::get('/taches/pilote', [TacheController::class, 'pilote'])->name('taches.pilote');
    Route::get('/taches/pilote/export', [TacheController::class, 'exporterPilote'])->name('taches.pilote.export');
    Route::get('/taches/export', [TacheController::class, 'exporter'])->name('taches.export');
    Route::post('/taches', [TacheController::class, 'store'])->name('taches.store');
    Route::post('/taches/groupe', [TacheController::class, 'groupe'])->name('taches.groupe');
    Route::get('/taches/{tache}', [TacheController::class, 'show'])->name('taches.show');
    Route::put('/taches/{tache}', [TacheController::class, 'update'])->name('taches.update');
    Route::patch('/taches/{tache}/statut', [TacheController::class, 'statut'])->name('taches.statut');
    Route::delete('/taches/{tache}', [TacheController::class, 'destroy'])->name('taches.destroy');
    Route::post('/taches/dupliquer-veille', [TacheController::class, 'dupliquerVeille'])->name('taches.dupliquer-veille');

    // US-09 : Blocages
    Route::post('/taches/{tache}/blocages', [BlocageController::class, 'store'])->name('blocages.store');
    Route::patch('/blocages/{blocage}/lever', [BlocageController::class, 'lever'])->name('blocages.lever');

    // US-10 : Commentaires
    Route::post('/taches/{tache}/commentaires', [CommentaireController::class, 'store'])->name('commentaires.store');

    // US-11 : Sprints
    Route::get('/sprints', [SprintController::class, 'index'])->name('sprints.index');
    Route::post('/sprints', [SprintController::class, 'store'])->name('sprints.store');
    Route::get('/sprints/{sprint}', [SprintController::class, 'show'])->name('sprints.show');
    Route::get('/sprints/{sprint}/planning', [SprintController::class, 'planning'])->name('sprints.planning');
    Route::get('/sprints/{sprint}/planning/modele', [SprintController::class, 'modelePlanning'])->name('sprints.planning.modele');
    Route::put('/sprints/{sprint}', [SprintController::class, 'update'])->name('sprints.update');
    Route::post('/sprints/{sprint}/cloturer', [SprintController::class, 'cloturer'])->name('sprints.cloturer');
    Route::post('/sprints/{sprint}/demarrer', [SprintController::class, 'demarrer'])->name('sprints.demarrer');
    Route::post('/sprints/{sprint}/arreter', [SprintController::class, 'arreter'])->name('sprints.arreter');
    Route::post('/sprints/{sprint}/rectification', [SprintController::class, 'ouvrirRectification'])->name('sprints.rectification.ouvrir');
    Route::post('/sprints/{sprint}/structure', [SprintController::class, 'restaurerStructure'])->name('sprints.structure.restaurer');
    Route::delete('/sprints/{sprint}/rectification', [SprintController::class, 'fermerRectification'])->name('sprints.rectification.fermer');
    Route::get('/api/projets/{projet}/sprints', [SprintController::class, 'parProjet'])->name('api.sprints');
    Route::post('/sprints/{sprint}/taches/rattacher', [SprintController::class, 'rattacherTaches'])->name('sprints.taches.rattacher');
    Route::post('/sprints/{sprint}/taches/rectifier', [SprintController::class, 'rectifierTaches'])->name('sprints.taches.rectifier');
    Route::post('/sprints/{sprint}/taches', [SprintController::class, 'ajouterTache'])->name('sprints.ajouter-tache');
    Route::put('/sprints/{sprint}/taches/{tache}', [SprintController::class, 'modifierTache'])->name('sprints.modifier-tache');
    Route::delete('/sprints/{sprint}/taches/{tache}', [SprintController::class, 'supprimerTache'])->name('sprints.supprimer-tache');
    Route::delete('/sprints/{sprint}', [SprintController::class, 'destroy'])->name('sprints.destroy');
    Route::post('/sprints/importer', [SprintController::class, 'importerTaches'])->name('sprints.importer');
    Route::post('/sprints/{sprint}/toggle-visibilite', [SprintController::class, 'toggleVisibilite'])->name('sprints.toggle-visibilite');
    Route::post('/sprints/{sprint}/update-exclusions', [SprintController::class, 'updateExclusions'])->name('sprints.update-exclusions');
    // Sprint Planning (Scrum) : user stories du sprint, tâche testée
    Route::patch('/sprints/{sprint}/periode', [SprintController::class, 'arbitrerPeriode'])->name('sprints.periode');
    Route::post('/sprints/{sprint}/user-stories', [SprintController::class, 'attacherUserStories'])->name('sprints.user-stories.attacher');
    Route::patch('/sprints/{sprint}/user-stories/{userStory}/planification', [SprintController::class, 'planifierUserStory'])->name('sprints.user-stories.planifier');
    Route::delete('/sprints/{sprint}/user-stories/{userStory}', [SprintController::class, 'detacherUserStory'])->name('sprints.user-stories.detacher');
    Route::patch('/sprints/{sprint}/taches/{tache}/teste', [SprintController::class, 'basculerTeste'])->name('sprints.taches.teste');

    // Espace projet (Scrum) : équipe, Product Backlog
    Route::get('/projets/{projet}/espace', [ProjetScrumController::class, 'show'])->name('projets.espace');
    Route::post('/projets/{projet}/collaborateurs', [ProjetScrumController::class, 'ajouterCollaborateur'])->name('projets.collaborateurs.store');
    Route::put('/projets/{projet}/collaborateurs/{collaborateur}', [ProjetScrumController::class, 'modifierCollaborateur'])->name('projets.collaborateurs.update');
    Route::patch('/projets/{projet}/collaborateurs/{collaborateur}/retirer', [ProjetScrumController::class, 'retirerCollaborateur'])->name('projets.collaborateurs.retirer');
    Route::post('/projets/{projet}/user-stories', [ProjetScrumController::class, 'storeUserStory'])->name('projets.user-stories.store');
    Route::put('/user-stories/{userStory}', [ProjetScrumController::class, 'updateUserStory'])->name('user-stories.update');
    Route::post('/projets/{projet}/epics/renommer', [ProjetScrumController::class, 'renommerEpic'])->name('projets.epics.renommer');
    Route::delete('/user-stories/{userStory}', [ProjetScrumController::class, 'destroyUserStory'])->name('user-stories.destroy');
    Route::post('/projets/{projet}/user-stories/groupe', [ProjetScrumController::class, 'actionGroupeeStories'])->name('projets.user-stories.groupe');
    Route::patch('/user-stories/{userStory}/revue', [ProjetScrumController::class, 'revueUserStory'])->name('user-stories.revue');
    Route::patch('/user-stories/{userStory}/restaurer', [ProjetScrumController::class, 'restaurerUserStory'])->name('user-stories.restaurer');
    Route::patch('/user-stories/{userStory}/statut', [ProjetScrumController::class, 'statutUserStory'])->name('user-stories.statut');
    Route::patch('/user-stories/{userStory}/avancement', [ProjetScrumController::class, 'avancementUserStory'])->name('user-stories.avancement');
    Route::post('/projets/{projet}/user-stories/import', [ProjetScrumController::class, 'importerBacklog'])->name('projets.backlog.import');
    Route::get('/projets/{projet}/user-stories/modele', [ProjetScrumController::class, 'modeleImport'])->name('projets.backlog.modele');
    Route::get('/projets/{projet}/user-stories/export', [ProjetScrumController::class, 'exporterBacklog'])->name('projets.backlog.export');
    Route::get('/projets/{projet}/classeur-scrum', [ProjetScrumController::class, 'exporterConsolide'])->name('projets.export.consolide');
    Route::post('/projets/{projet}/import-consolide', [ProjetScrumController::class, 'importerConsolide'])->name('projets.import.consolide');
    // Cérémonies Scrum du sprint
    Route::get('/daily-scrum', [SprintScrumController::class, 'rapportsDaily'])->name('scrum.rapports');
    Route::get('/sprints/{sprint}/daily', [SprintScrumController::class, 'dailies'])->name('scrum.dailies');
    Route::post('/sprints/{sprint}/daily', [SprintScrumController::class, 'storeDaily'])->name('scrum.daily.store');
    Route::get('/sprints/{sprint}/daily/{daily}', [SprintScrumController::class, 'daily'])->name('scrum.daily');
    // Daily (de sprint ou hors sprint) : adresses communes
    Route::post('/daily-scrum', [SprintScrumController::class, 'storeHorsSprint'])->name('scrum.daily.hors-sprint');
    Route::get('/daily-scrum/{daily}', [SprintScrumController::class, 'afficher'])->name('scrum.d.show');
    Route::put('/daily-scrum/{daily}', [SprintScrumController::class, 'updateDaily'])->name('scrum.d.update');
    Route::post('/daily-scrum/{daily}/recalculer', [SprintScrumController::class, 'recalculerDaily'])->name('scrum.d.recalculer');
    Route::post('/daily-scrum/{daily}/entrees', [SprintScrumController::class, 'ajouterEntree'])->name('scrum.d.entree.ajouter');
    Route::delete('/daily-scrum/{daily}/entrees/{entree}', [SprintScrumController::class, 'retirerEntree'])->name('scrum.d.entree.retirer');
    Route::post('/daily-scrum/{daily}/publier', [SprintScrumController::class, 'publierDaily'])->name('scrum.d.publier');
    Route::post('/daily-scrum/{daily}/depublier', [SprintScrumController::class, 'depublierDaily'])->name('scrum.d.depublier');
    Route::delete('/daily-scrum/{daily}', [SprintScrumController::class, 'destroyDaily'])->name('scrum.d.destroy');
    Route::get('/sprints/{sprint}/demo', [SprintScrumController::class, 'demo'])->name('scrum.demo');
    Route::get('/sprints/{sprint}/review', [SprintScrumController::class, 'review'])->name('scrum.review');
    Route::put('/sprints/{sprint}/review', [SprintScrumController::class, 'updateReview'])->name('scrum.review.update');
    Route::post('/sprints/{sprint}/review/valider', [SprintScrumController::class, 'validerReview'])->name('scrum.review.valider');
    Route::get('/sprints/{sprint}/retrospective', [SprintScrumController::class, 'retro'])->name('scrum.retro');
    Route::put('/sprints/{sprint}/retrospective', [SprintScrumController::class, 'updateRetro'])->name('scrum.retro.update');
    Route::post('/sprints/{sprint}/compte-rendu/{type}/rouvrir', [SprintScrumController::class, 'rouvrir'])->name('scrum.rouvrir');
    Route::get('/sprints/{sprint}/archive-scrum', [SprintScrumController::class, 'archive'])->name('scrum.archive');
    Route::get('/sprints/{sprint}/points', [SprintScrumController::class, 'points'])->name('scrum.points');
    Route::get('/sprints/{sprint}/point-collaborateur', [SprintScrumController::class, 'pointCollaborateur'])->name('scrum.point');
    // Équipe du sprint (ajouts / retraits propres au sprint)
    Route::post('/sprints/{sprint}/equipe', [SprintScrumController::class, 'ajouterMembre'])->name('scrum.equipe.ajouter');
    Route::delete('/sprints/{sprint}/equipe/{user}', [SprintScrumController::class, 'retirerMembre'])->name('scrum.equipe.retirer');
    Route::patch('/sprints/{sprint}/equipe/{user}', [SprintScrumController::class, 'reintegrerMembre'])->name('scrum.equipe.reintegrer');

    // US-12 : Arbitrages T3
    Route::post('/taches/{tache}/arbitrage', [ArbitrageController::class, 'demander'])->name('arbitrages.demander');
    Route::get('/arbitrages', [ArbitrageController::class, 'index'])->name('arbitrages.index');
    // Échéances & urgences
    Route::get('/echeances', [\App\Http\Controllers\EcheanceController::class, 'index'])->name('echeances.index');
    Route::post('/echeances', [\App\Http\Controllers\EcheanceController::class, 'store'])->name('echeances.store');
    Route::post('/echeances/urgence', [\App\Http\Controllers\EcheanceController::class, 'urgence'])->name('echeances.urgence');
    Route::get('/echeances/{echeance}/fiche', [\App\Http\Controllers\EcheanceController::class, 'fiche'])->name('echeances.fiche');
    Route::post('/echeances/{echeance}/commentaires', [\App\Http\Controllers\EcheanceController::class, 'commenter'])->name('echeances.commenter');
    Route::put('/echeances/{echeance}', [\App\Http\Controllers\EcheanceController::class, 'update'])->name('echeances.update');
    Route::patch('/echeances/{echeance}/reporter', [\App\Http\Controllers\EcheanceController::class, 'reporter'])->name('echeances.reporter');
    Route::patch('/echeances/{echeance}/cloturer', [\App\Http\Controllers\EcheanceController::class, 'cloturer'])->name('echeances.cloturer');
    Route::patch('/echeances/{echeance}/rouvrir', [\App\Http\Controllers\EcheanceController::class, 'rouvrir'])->name('echeances.rouvrir');
    Route::delete('/echeances/{echeance}', [\App\Http\Controllers\EcheanceController::class, 'destroy'])->name('echeances.destroy');
    Route::patch('/arbitrages/{arbitrage}', [ArbitrageController::class, 'decider'])->name('arbitrages.decider');
    Route::post('/arbitrages/evenement/{evenement}/recommander', [ArbitrageController::class, 'recommander'])->name('arbitrages.recommander');

    // US-13/14 : Saisie quotidienne + confirmation + événements
    Route::get('/saisie', [SaisieController::class, 'index'])->name('saisie.index');
    Route::post('/saisie/{tache}/confirmer', [SaisieController::class, 'confirmer'])->name('saisie.confirmer');
    Route::post('/saisie/evenement', [SaisieController::class, 'evenement'])->name('saisie.evenement');
    Route::patch('/saisie/{jour}/justifier', [SaisieController::class, 'justifier'])->name('saisie.justifier');
    Route::post('/saisie/rappeler', [SaisieController::class, 'rappeler'])->name('saisie.rappeler');
    Route::post('/saisie/notifier', [SaisieController::class, 'notifierCollaborateurs'])->name('saisie.notifier');
    Route::post('/saisie/absence', [SaisieController::class, 'declarerAbsence'])->name('saisie.absence');
    Route::delete('/saisie/absence/{absence}', [SaisieController::class, 'annulerAbsence'])->name('saisie.absence.annuler');

    // US-21 : Notifications in-app (JSON + page)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/api/notifications', [NotificationController::class, 'nonLues'])->name('api.notifications');
    Route::patch('/api/notifications/{notification}/lire', [NotificationController::class, 'lire'])->name('api.notifications.lire');
    Route::post('/api/notifications/tout-lire', [NotificationController::class, 'toutLire'])->name('api.notifications.tout-lire');
    Route::post('/notifications/envoyer', [NotificationController::class, 'envoyer'])->name('notifications.envoyer');

    // Recherche globale
    Route::get('/api/recherche', [DashboardController::class, 'recherche'])->name('api.recherche');

    // Profil & changement mot de passe
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::patch('/profil/mot-de-passe', [ProfilController::class, 'updateMotDePasse'])->name('profil.password');
    Route::post('/admin/utilisateurs/{utilisateur}/reset-mdp', [ProfilController::class, 'resetMotDePasse'])->name('admin.utilisateurs.reset-mdp');

    // Objectifs individuels
    Route::get('/objectifs', [ObjectifController::class, 'index'])->name('objectifs.index');
    Route::post('/objectifs', [ObjectifController::class, 'store'])->name('objectifs.store');
    Route::put('/objectifs/{objectif}', [ObjectifController::class, 'update'])->name('objectifs.update');
    Route::post('/objectifs/{objectif}/valider', [ObjectifController::class, 'valider'])->name('objectifs.valider');
    Route::delete('/objectifs/{objectif}', [ObjectifController::class, 'destroy'])->name('objectifs.destroy');
    Route::post('/objectifs/evaluer', [ObjectifController::class, 'evaluer'])->name('objectifs.evaluer');

    // Résultats clés (KR)
    Route::post('/objectifs/{objectif}/kr', [ObjectifController::class, 'storeKR'])->name('objectifs.kr.store');
    Route::put('/kr/{kr}', [ObjectifController::class, 'updateKR'])->name('objectifs.kr.update');
    Route::delete('/kr/{kr}', [ObjectifController::class, 'destroyKR'])->name('objectifs.kr.destroy');

    // Liaison tâches ↔ objectifs
    Route::post('/objectifs/{objectif}/taches', [ObjectifController::class, 'lierTache'])->name('objectifs.taches.lier');
    Route::delete('/objectifs/{objectif}/taches/{tache}', [ObjectifController::class, 'delierTache'])->name('objectifs.taches.delier');

    // Verdict des indicateurs
    Route::put('/kr/{kr}/valider', [ObjectifController::class, 'validerIndicateur'])->name('objectifs.kr.valider');
    Route::put('/kr/{kr}/reset-validation', [ObjectifController::class, 'resetIndicateur'])->name('objectifs.kr.resetValidation');

    // Reporting (pilotes)
    Route::get('/reporting', [ReportingController::class, 'index'])->name('reporting.index');
    Route::get('/reporting/imprimer', [ReportingController::class, 'imprimer'])->name('reporting.imprimer');

    // Comptes rendus
    Route::get('/comptes-rendus', [CompteRenduController::class, 'index'])->name('comptes-rendus.index');
    Route::get('/comptes-rendus/creer', [CompteRenduController::class, 'create'])->name('comptes-rendus.create');
    Route::post('/comptes-rendus/designer', [CompteRenduController::class, 'designer'])->name('comptes-rendus.designer');
    Route::get('/comptes-rendus/{cr}/sprint-actuel', [CompteRenduController::class, 'sprintActuel'])->name('comptes-rendus.sprint-actuel');
    Route::get('/comptes-rendus/scribe-du-jour', [CompteRenduController::class, 'scribe'])->name('comptes-rendus.scribe');
    Route::get('/comptes-rendus/{cr}', [CompteRenduController::class, 'show'])->name('comptes-rendus.show');
    Route::get('/comptes-rendus/{cr}/editer', [CompteRenduController::class, 'edit'])->name('comptes-rendus.edit');
    // Rapport de review, niveau 1 : évaluation rapide (tableau des activités), aperçu de l'impact, publication
    Route::get('/comptes-rendus/{cr}/evaluation', [CompteRenduController::class, 'evaluation'])->name('comptes-rendus.evaluation');
    Route::put('/comptes-rendus/{cr}/evaluation', [CompteRenduController::class, 'enregistrerEvaluation'])->name('comptes-rendus.evaluation.enregistrer');
    Route::post('/comptes-rendus/{cr}/evaluation/apercu', [CompteRenduController::class, 'apercuEvaluation'])->name('comptes-rendus.evaluation.apercu');
    Route::post('/comptes-rendus/{cr}/evaluation/appliquer', [CompteRenduController::class, 'appliquerEvaluation'])->name('comptes-rendus.evaluation.appliquer');
    // Rapport publié : lecteurs choisis par le pilote, retrait de la publication
    Route::patch('/comptes-rendus/{cr}/visibilite', [CompteRenduController::class, 'visibilite'])->name('comptes-rendus.visibilite');
    Route::post('/comptes-rendus/{cr}/retirer', [CompteRenduController::class, 'retirerPublication'])->name('comptes-rendus.retirer');
    Route::put('/comptes-rendus/{cr}', [CompteRenduController::class, 'update'])->name('comptes-rendus.update');
    Route::post('/comptes-rendus/{cr}/confirmer', [CompteRenduController::class, 'confirmer'])->name('comptes-rendus.confirmer');
    Route::post('/comptes-rendus/{cr}/transmettre', [CompteRenduController::class, 'transmettre'])->name('comptes-rendus.transmettre');
    Route::post('/comptes-rendus/{cr}/main', [CompteRenduController::class, 'passerMain'])->name('comptes-rendus.main');
    Route::post('/comptes-rendus/{cr}/relire', [CompteRenduController::class, 'relire'])->name('comptes-rendus.relire');
    // Rédaction à plusieurs : co-rédacteurs autorisés par le pilote, plume de rédaction
    Route::post('/comptes-rendus/{cr}/co-redacteurs', [CompteRenduController::class, 'ajouterCoRedacteur'])->name('comptes-rendus.co.ajouter');
    Route::delete('/comptes-rendus/{cr}/co-redacteurs/{u}', [CompteRenduController::class, 'retirerCoRedacteur'])->name('comptes-rendus.co.retirer');
    Route::post('/comptes-rendus/{cr}/plume', [CompteRenduController::class, 'plume'])->name('comptes-rendus.plume');
    Route::post('/comptes-rendus/{cr}/plume/liberer', [CompteRenduController::class, 'libererPlume'])->name('comptes-rendus.plume.liberer');
    Route::get('/comptes-rendus/{cr}/telecharger', [CompteRenduController::class, 'telecharger'])->name('comptes-rendus.telecharger');
    Route::get('/comptes-rendus/{cr}/imprimer', [CompteRenduController::class, 'imprimer'])->name('comptes-rendus.imprimer');
    Route::delete('/comptes-rendus/{cr}', [CompteRenduController::class, 'destroy'])->name('comptes-rendus.destroy');

    // CR Review Sprint (format review_v1 - document formel)
    Route::get('/comptes-rendus/{cr}/review-sprint', [CompteRenduController::class, 'editReviewSprint'])->name('comptes-rendus.review-sprint.edit');
    Route::put('/comptes-rendus/{cr}/review-sprint', [CompteRenduController::class, 'updateReviewSprint'])->name('comptes-rendus.review-sprint.update');
    Route::post('/comptes-rendus/{cr}/review-sprint/confirmer', [CompteRenduController::class, 'confirmerReviewSprint'])->name('comptes-rendus.review-sprint.confirmer');

    // Exports xlsx (pilotes : direction, charge_operations, admin)
    Route::get('/exports', [ExportController::class, 'index'])->name('export.index');
    Route::get('/exports/collaborateurs', [ExportController::class, 'collaborateurs'])->name('export.collaborateurs');
    Route::get('/exports/taches', [ExportController::class, 'taches'])->name('export.taches');
    Route::get('/exports/sprint/{sprint}', [ExportController::class, 'sprint'])->name('export.sprint');
    Route::get('/exports/evenements', [ExportController::class, 'evenements'])->name('export.evenements');
    Route::get('/exports/vehicules', [ExportController::class, 'vehicules'])->name('export.vehicules');
    Route::get('/exports/recettes', [ExportController::class, 'recettes'])->name('export.recettes');
    Route::get('/exports/pannes', [ExportController::class, 'pannes'])->name('export.pannes');
    Route::get('/exports/chauffeurs', [ExportController::class, 'chauffeurs'])->name('export.chauffeurs');

    // Parc automobile
    Route::get('/parc', [ParcController::class, 'index'])->name('parc.index');
    Route::post('/parc/vehicules', [ParcController::class, 'storeVehicule'])->name('parc.vehicules.store');
    Route::put('/parc/vehicules/{vehicule}', [ParcController::class, 'updateVehicule'])->name('parc.vehicules.update');
    Route::delete('/parc/vehicules/{vehicule}', [ParcController::class, 'destroyVehicule'])->name('parc.vehicules.destroy');
    Route::patch('/parc/vehicules/{vehicule}/statut', [ParcController::class, 'changerStatutVehicule'])->name('parc.vehicules.statut');
    Route::post('/parc/pannes', [ParcController::class, 'storePanne'])->name('parc.pannes.store');
    Route::put('/parc/pannes/{panne}', [ParcController::class, 'updatePanne'])->name('parc.pannes.update');
    Route::delete('/parc/pannes/{panne}', [ParcController::class, 'destroyPanne'])->name('parc.pannes.destroy');
    Route::post('/parc/pannes/{panne}/lignes', [ParcController::class, 'storeLigneIntervention'])->name('parc.pannes.lignes.store');
    Route::put('/parc/pannes/lignes/{ligne}', [ParcController::class, 'updateLigneIntervention'])->name('parc.pannes.lignes.update');
    Route::delete('/parc/pannes/lignes/{ligne}', [ParcController::class, 'destroyLigneIntervention'])->name('parc.pannes.lignes.destroy');
    Route::post('/parc/recettes', [ParcController::class, 'storeRecette'])->name('parc.recettes.store');
    Route::put('/parc/recettes/{recette}', [ParcController::class, 'updateRecette'])->name('parc.recettes.update');
    Route::delete('/parc/recettes/{recette}', [ParcController::class, 'destroyRecette'])->name('parc.recettes.destroy');
    Route::post('/parc/recettes/valider-journee', [ParcController::class, 'validerJournee'])->name('parc.recettes.validerJournee');
    Route::post('/parc/maintenances', [ParcController::class, 'storeMaintenance'])->name('parc.maintenances.store');
    Route::put('/parc/maintenances/{maintenance}', [ParcController::class, 'updateMaintenance'])->name('parc.maintenances.update');
    Route::put('/parc/maintenances/{maintenance}/facture', [ParcController::class, 'factureMaintenance'])->name('parc.maintenances.facture');
    Route::put('/parc/pannes/{panne}/facture', [ParcController::class, 'facturePanne'])->name('parc.pannes.facture');
    Route::put('/parc/maintenances/{maintenance}/realiser', [ParcController::class, 'realiserMaintenance'])->name('parc.maintenances.realiser');
    Route::delete('/parc/maintenances/{maintenance}', [ParcController::class, 'destroyMaintenance'])->name('parc.maintenances.destroy');
    Route::post('/parc/penalites', [ParcController::class, 'storePenalite'])->name('parc.penalites.store');
    Route::put('/parc/penalites/{penalite}', [ParcController::class, 'updatePenalite'])->name('parc.penalites.update');
    Route::delete('/parc/penalites/{penalite}', [ParcController::class, 'destroyPenalite'])->name('parc.penalites.destroy');
    Route::post('/parc/penalites/{penalite}/paiement', [ParcController::class, 'storePaiementPenalite'])->name('parc.penalites.paiement');
    // Recouvrements
    Route::post('/parc/recouvrements/{recouvrement}/versement', [ParcController::class, 'storeVersement'])->name('parc.recouvrements.versement');
    Route::patch('/parc/recouvrements/{recouvrement}/annuler', [ParcController::class, 'annulerRecouvrement'])->name('parc.recouvrements.annuler');
    Route::post('/parc/modalites', [ParcController::class, 'ajouterModalite'])->name('parc.modalites.store');
    Route::post('/parc/communes', [ParcController::class, 'ajouterCommune'])->name('parc.communes.store');
    Route::put('/parc/lieu/{type}/{id}', [ParcController::class, 'confirmerLieu'])->whereIn('type', ['panne', 'maintenance', 'penalite'])->whereNumber('id')->name('parc.lieu.confirmer');
    Route::post('/parc/suppression-groupee', [ParcController::class, 'supprimerSelection'])->name('parc.suppression.groupee');
    // Bibliothèque de carte servie par l'application (voir BibliothequeCarteController)
    Route::get('/parc/carte-bibliotheque/{fichier}', \App\Http\Controllers\BibliothequeCarteController::class)->whereIn('fichier', ['script', 'style'])->name('parc.carte.bibliotheque');
    Route::post('/parametres/modalites', [\App\Http\Controllers\ModaliteController::class, 'store'])->name('modalites.store');

    // Centre de ressources documentaires
    Route::get('/ressources', [\App\Http\Controllers\RessourceController::class, 'index'])->name('ressources.index');
    Route::post('/ressources', [\App\Http\Controllers\RessourceController::class, 'store'])->name('ressources.store');
    Route::get('/ressources/droits', [\App\Http\Controllers\RessourceController::class, 'droits'])->name('ressources.droits');
    Route::put('/ressources/droits/module', [\App\Http\Controllers\RessourceController::class, 'enregistrerModule'])->name('ressources.droits.module');
    Route::put('/ressources/droits/categories/{categorie}', [\App\Http\Controllers\RessourceController::class, 'regleCategorie'])->name('ressources.droits.categorie');
    Route::put('/ressources/droits/productions/{categorie}', [\App\Http\Controllers\RessourceController::class, 'regleProduction'])->name('ressources.droits.production');
    Route::patch('/ressources/acces', [\App\Http\Controllers\RessourceController::class, 'accesGroupe'])->name('ressources.acces');
    Route::put('/ressources/{ressource}', [\App\Http\Controllers\RessourceController::class, 'update'])->name('ressources.update');
    Route::delete('/ressources/{ressource}', [\App\Http\Controllers\RessourceController::class, 'destroy'])->name('ressources.destroy');
    Route::get('/ressources/{ressource}/apercu', [\App\Http\Controllers\RessourceController::class, 'apercu'])->name('ressources.apercu');
    Route::get('/ressources/{ressource}/telecharger', [\App\Http\Controllers\RessourceController::class, 'telecharger'])->name('ressources.telecharger');
    Route::patch('/parc/recouvrements/{recouvrement}/lever', [ParcController::class, 'leverRecouvrement'])->name('parc.recouvrements.lever');
    Route::delete('/parc/recouvrements/{recouvrement}', [ParcController::class, 'destroyRecouvrement'])->name('parc.recouvrements.destroy');
    Route::post('/parc/chauffeurs', [ParcController::class, 'storeChauffeur'])->name('parc.chauffeurs.store');
    Route::put('/parc/chauffeurs/{chauffeur}', [ParcController::class, 'updateChauffeur'])->name('parc.chauffeurs.update');
    Route::patch('/parc/chauffeurs/{chauffeur}/statut', [ParcController::class, 'changerStatutChauffeur'])->name('parc.chauffeurs.statut');
    Route::delete('/parc/chauffeurs/{chauffeur}', [ParcController::class, 'destroyChauffeur'])->name('parc.chauffeurs.destroy');
    Route::post('/parc/chauffeurs/affecter', [ParcController::class, 'affecterChauffeur'])->name('parc.chauffeurs.affecter');
    Route::delete('/parc/vehicules/{vehicule}/chauffeurs/{chauffeur}', [ParcController::class, 'detacherChauffeur'])->name('parc.chauffeurs.detacher');
    Route::get('/parc/vehicules/{vehicule}/fiche', [ParcController::class, 'ficheVehicule'])->name('parc.vehicules.fiche');
    Route::get('/parc/chauffeurs/{chauffeur}/fiche', [ParcController::class, 'ficheChauffeur'])->name('parc.chauffeurs.fiche');
    Route::get('/parc/apercu/{type}/{id}', [ParcController::class, 'apercu'])->whereAlpha('type')->whereNumber('id')->name('parc.apercu');
    // Dépenses
    Route::post('/parc/depenses', [ParcController::class, 'storeDepense'])->name('parc.depenses.store');
    Route::put('/parc/depenses/{depense}', [ParcController::class, 'updateDepense'])->name('parc.depenses.update');
    Route::delete('/parc/depenses/{depense}', [ParcController::class, 'destroyDepense'])->name('parc.depenses.destroy');
    Route::post('/parc/emprunts/{emprunt}/remboursement', [ParcController::class, 'storeRemboursement'])->name('parc.emprunts.remboursement');
    Route::delete('/parc/emprunts/{emprunt}', [ParcController::class, 'destroyEmprunt'])->name('parc.emprunts.destroy');

    // Prêts accordés
    Route::post('/parc/prets', [ParcController::class, 'storePret'])->name('parc.prets.store');
    Route::post('/parc/prets/{pret}/remboursement', [ParcController::class, 'storeRemboursementPret'])->name('parc.prets.remboursement');
    Route::delete('/parc/prets/{pret}', [ParcController::class, 'destroyPret'])->name('parc.prets.destroy');

    // Autres ressources
    Route::post('/parc/ressources', [ParcController::class, 'storeAutreRessource'])->name('parc.ressources.store');
    Route::put('/parc/ressources/{ressource}', [ParcController::class, 'updateAutreRessource'])->name('parc.ressources.update');
    Route::delete('/parc/ressources/{ressource}', [ParcController::class, 'destroyAutreRessource'])->name('parc.ressources.destroy');

    // Workflow motif recettes
    Route::patch('/parc/recettes/{recette}/valider-motif', [ParcController::class, 'validerMotif'])->name('parc.recettes.validerMotif');
    Route::patch('/parc/recettes/{recette}/invalider-motif', [ParcController::class, 'invaliderMotif'])->name('parc.recettes.invaliderMotif');

    // Documents du parc (pièces de chaque opération, aperçu, renouvellement, archivage motivé)
    Route::get('/parc/documents/fichier/{document}/apercu', [DocumentParcController::class, 'apercu'])->name('parc.documents.apercu');
    Route::get('/parc/documents/fichier/{document}/telecharger', [DocumentParcController::class, 'telecharger'])->name('parc.documents.telecharger');
    Route::delete('/parc/documents/fichier/{document}', [DocumentParcController::class, 'destroy'])->name('parc.documents.destroy');
    Route::post('/parc/documents/retrait-groupe', [DocumentParcController::class, 'retirerSelection'])->name('parc.documents.retrait-groupe');
    Route::post('/parc/documents/fichier/{document}/rejoindre', [DocumentParcController::class, 'rejoindre'])->name('parc.documents.rejoindre');
    Route::get('/parc/documents/{type}/{id}', [DocumentParcController::class, 'liste'])->whereAlpha('type')->whereNumber('id')->name('parc.documents.liste');
    Route::post('/parc/documents/{type}/{id}', [DocumentParcController::class, 'store'])->whereAlpha('type')->whereNumber('id')->name('parc.documents.store');
    Route::get('/parc/reporting', [ReportingParcController::class, 'index'])->name('reporting.parc');
    Route::get('/parc/reporting/vehicules/{vehicule}', [ReportingParcController::class, 'vehicule'])->name('reporting.parc.vehicule');

    // Pointage & Présence
    Route::get('/observations', [ObservationController::class, 'index'])->name('observations.index');
    Route::post('/observations', [ObservationController::class, 'store'])->name('observations.store');
    Route::put('/observations/{observation}', [ObservationController::class, 'update'])->name('observations.update');
    Route::delete('/observations/{observation}', [ObservationController::class, 'destroy'])->name('observations.destroy');
    Route::post('/observations/{observation}/deleguer-suivi', [ObservationController::class, 'deleguerSuivi'])->name('observations.deleguer-suivi');
    Route::get('/observations/stats-collaborateur', [ObservationController::class, 'statsCollaborateur'])->name('observations.stats-collaborateur');
    Route::get('/observations/fiche-collaborateur', [ObservationController::class, 'ficheCollaborateur'])->name('observations.fiche-collaborateur');
    Route::get('/observations/fiche-collaborateur/export', [ObservationController::class, 'exporterFiche'])->name('observations.fiche-collaborateur.export');
    Route::get('/observations/{observation}/resume', [ObservationController::class, 'resume'])->name('observations.resume');

    // Planning Réunions
    Route::get('/planning', [PlanningReunionController::class, 'index'])->name('planning.index');
    Route::post('/planning/generer', [PlanningReunionController::class, 'generer'])->name('planning.generer');
    Route::post('/planning/participant', [PlanningReunionController::class, 'ajouterParticipant'])->name('planning.ajouter');
    Route::post('/planning/participant/{participant}/retirer', [PlanningReunionController::class, 'retirerParticipant'])->name('planning.retirer');
    Route::post('/planning/type', [PlanningReunionController::class, 'storeType'])->name('planning.type.store');
    Route::post('/planning/role', [PlanningReunionController::class, 'storeRole'])->name('planning.role.store');
    Route::post('/planning/role/{role}/supprimer', [PlanningReunionController::class, 'destroyRole'])->name('planning.role.destroy');
    Route::post('/planning/{affectation}/absence', [PlanningReunionController::class, 'signalerAbsence'])->name('planning.absence');
    Route::put('/planning/type/{type}', [PlanningReunionController::class, 'updateType'])->name('planning.type.update');
    Route::put('/planning/affectation/{affectation}', [PlanningReunionController::class, 'modifierAffectation'])->name('planning.affectation.update');
    Route::delete('/planning/instance', [PlanningReunionController::class, 'supprimerInstance'])->name('planning.instance.destroy');

    Route::get('/pointage', [PointageController::class, 'index'])->name('pointage.index');
    Route::get('/pointage/export', [PointageController::class, 'exporter'])->name('pointage.export');
    Route::post('/pointage/arrivee', [PointageController::class, 'pointerArrivee'])->name('pointage.arrivee');
    Route::post('/pointage/depart', [PointageController::class, 'pointerDepart'])->name('pointage.depart');
    Route::post('/pointage/{pointage}/motif', [PointageController::class, 'sauverMotif'])->name('pointage.motif');
    Route::post('/pointage/absent', [PointageController::class, 'marquerAbsent'])->name('pointage.absent');
    Route::post('/pointage/pointer-pour', [PointageController::class, 'pointerPour'])->name('pointage.pointer-pour');
    Route::put('/pointage/{pointage}/corriger', [PointageController::class, 'corriger'])->name('pointage.corriger');
    Route::post('/pointage/jour-special', [PointageController::class, 'ajouterJourSpecial'])->name('pointage.jour-special.ajouter');
    Route::post('/pointage/jour-special/{jour}/retirer', [PointageController::class, 'retirerJourSpecial'])->name('pointage.jour-special.retirer');

    // M8 - Administration (US-01→05)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
        Route::get('/utilisateurs/creer', [UtilisateurController::class, 'create'])->name('utilisateurs.create');
        Route::post('/utilisateurs', [UtilisateurController::class, 'store'])->name('utilisateurs.store');
        Route::get('/utilisateurs/{utilisateur}/modifier', [UtilisateurController::class, 'edit'])->name('utilisateurs.edit');
        Route::put('/utilisateurs/{utilisateur}', [UtilisateurController::class, 'update'])->name('utilisateurs.update');
        Route::patch('/utilisateurs/{utilisateur}/toggle', [UtilisateurController::class, 'toggleActif'])->name('utilisateurs.toggle');

        Route::get('/poles', [PoleController::class, 'index'])->name('poles.index');
        Route::post('/poles', [PoleController::class, 'store'])->name('poles.store');
        Route::put('/poles/{pole}', [PoleController::class, 'update'])->name('poles.update');
        Route::delete('/poles/{pole}', [PoleController::class, 'destroy'])->name('poles.destroy');

        Route::get('/projets', [ProjetController::class, 'index'])->name('projets.index');
        Route::post('/projets', [ProjetController::class, 'store'])->name('projets.store');
        Route::put('/projets/{projet}', [ProjetController::class, 'update'])->name('projets.update');

        Route::get('/feries', [JourFerieController::class, 'index'])->name('feries.index');
        Route::post('/feries', [JourFerieController::class, 'store'])->name('feries.store');
        Route::put('/feries/{ferie}', [JourFerieController::class, 'update'])->name('feries.update');
        Route::delete('/feries/{ferie}', [JourFerieController::class, 'destroy'])->name('feries.destroy');

        Route::get('/horaires', [\App\Http\Controllers\Admin\HoraireTravailController::class, 'index'])->name('horaires.index');
        Route::post('/horaires', [\App\Http\Controllers\Admin\HoraireTravailController::class, 'store'])->name('horaires.store');
        Route::delete('/horaires/{horaire}', [\App\Http\Controllers\Admin\HoraireTravailController::class, 'destroy'])->name('horaires.destroy');

        Route::get('/domaines', [DomaineController::class, 'index'])->name('domaines.index');
        Route::post('/domaines', [DomaineController::class, 'store'])->name('domaines.store');
        Route::put('/domaines/{domaine}', [DomaineController::class, 'update'])->name('domaines.update');
        Route::delete('/domaines/{domaine}', [DomaineController::class, 'destroy'])->name('domaines.destroy');

        Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
        Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('/profils', [ProfilMesureController::class, 'index'])->name('profils.index');
        Route::post('/profils', [ProfilMesureController::class, 'store'])->name('profils.store');
        Route::put('/profils/{profil}', [ProfilMesureController::class, 'update'])->name('profils.update');
        Route::delete('/profils/{profil}', [ProfilMesureController::class, 'destroy'])->name('profils.destroy');

        Route::get('/types-evenement', [TypeEvenementController::class, 'index'])->name('types-evenement.index');
        Route::post('/types-evenement', [TypeEvenementController::class, 'store'])->name('types-evenement.store');
        Route::put('/types-evenement/{type}', [TypeEvenementController::class, 'update'])->name('types-evenement.update');
        Route::delete('/types-evenement/{type}', [TypeEvenementController::class, 'destroy'])->name('types-evenement.destroy');

        Route::get('/types-blocage', [TypeBlocageController::class, 'index'])->name('types-blocage.index');
        Route::post('/types-blocage', [TypeBlocageController::class, 'store'])->name('types-blocage.store');
        Route::put('/types-blocage/{type}', [TypeBlocageController::class, 'update'])->name('types-blocage.update');
        Route::delete('/types-blocage/{type}', [TypeBlocageController::class, 'destroy'])->name('types-blocage.destroy');

        Route::get('/titres-poste', [TitrePosteController::class, 'index'])->name('titres-poste.index');
        Route::post('/titres-poste', [TitrePosteController::class, 'store'])->name('titres-poste.store');
        Route::put('/titres-poste/{titre}', [TitrePosteController::class, 'update'])->name('titres-poste.update');
        Route::delete('/titres-poste/{titre}', [TitrePosteController::class, 'destroy'])->name('titres-poste.destroy');

        // Structure de l'organisation (domaines → services → pôles) : un seul écran
        Route::get('/organisation', [\App\Http\Controllers\Admin\OrganisationController::class, 'index'])->name('organisation.index');
        Route::post('/organisation', [\App\Http\Controllers\Admin\OrganisationController::class, 'store'])->name('organisation.store');
        Route::patch('/organisation/{niveau}/{id}', [\App\Http\Controllers\Admin\OrganisationController::class, 'update'])->name('organisation.update')->whereNumber('id');
        Route::delete('/organisation/{niveau}/{id}', [\App\Http\Controllers\Admin\OrganisationController::class, 'destroy'])->name('organisation.destroy')->whereNumber('id');

        // Listes de choix (types d'événement, de blocage, natures d'absence, titres de poste) : un seul écran
        Route::get('/listes', [\App\Http\Controllers\Admin\ListeChoixController::class, 'index'])->name('listes.index');
        Route::get('/acces', [\App\Http\Controllers\Admin\ListeChoixController::class, 'acces'])->name('acces.index');
        Route::post('/listes', [\App\Http\Controllers\Admin\ListeChoixController::class, 'store'])->name('listes.store');
        Route::patch('/listes/{liste}/{id}', [\App\Http\Controllers\Admin\ListeChoixController::class, 'update'])->name('listes.update')->whereNumber('id');
        Route::delete('/listes/{liste}/{id}', [\App\Http\Controllers\Admin\ListeChoixController::class, 'destroy'])->name('listes.destroy')->whereNumber('id');

        Route::get('/parc-parametres', [ParcParametreController::class, 'index'])->name('parc-parametres.index');
        Route::post('/parc-parametres', [ParcParametreController::class, 'update'])->name('parc-parametres.update');
        Route::post('/parc-parametres/exercice', [ParcParametreController::class, 'updateExercice'])->name('parc-parametres.exercice');
        Route::post('/parc-parametres/types', [ParcParametreController::class, 'storeType'])->name('parc-parametres.types.store');
        Route::put('/parc-parametres/types/{type}', [ParcParametreController::class, 'toggleType'])->name('parc-parametres.types.toggle');
        Route::patch('/parc-parametres/types/{type}', [ParcParametreController::class, 'updateType'])->name('parc-parametres.types.update');
        Route::delete('/parc-parametres/types/{type}', [ParcParametreController::class, 'destroyType'])->name('parc-parametres.types.destroy');
        Route::post('/parc-parametres/fichiers/nettoyer', [ParcParametreController::class, 'nettoyerFichiers'])->name('parc-parametres.fichiers.nettoyer');

        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/export', [AuditController::class, 'exporter'])->name('audit.export');

    });
});

require __DIR__.'/auth.php';
