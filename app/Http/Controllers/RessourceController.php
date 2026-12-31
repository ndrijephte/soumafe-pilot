<?php
namespace App\Http\Controllers;

use App\Models\{AuditLog, CategorieDocumentaire, CategorieProduction, CompteRendu, Projet, RessourceDocumentaire, Role, User};
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\{Schema, Storage};
use Illuminate\Support\Str;

/**
 * Centre de ressources documentaires : documents déposés par les collaborateurs (procédures, modèles, notes…)
 * et productions de la solution (comptes rendus validés), retrouvés par recherche et filtres.
 */
class RessourceController extends Controller
{
    private const DISQUE = 'local';
    /** Rôles pilotes : ils voient toutes les ressources et en gèrent les droits. */
    public const ROLES_PILOTES = ['administrateur', 'direction', 'charge_operations'];
    public const EXTENSIONS = 'pdf,doc,docx,odt,rtf,xls,xlsx,ods,csv,ppt,pptx,odp,txt,jpg,jpeg,png,webp,zip';
    public const TAILLE_MAX_KO = 20480;
    /** Familles de formats proposées au filtre. */
    public const FORMATS = ['PDF', 'Word', 'Excel', 'PowerPoint', 'Image', 'Archive', 'Texte'];

    public function index(Request $r)
    {
        $this->module($r);
        $user = $r->user();
        $f = [
            'q' => trim((string) $r->get('q')),
            'source' => in_array($r->get('source'), ['documents', 'productions'], true) ? $r->get('source') : '',
            'categorie' => (string) $r->get('categorie'),
            'format' => (string) $r->get('format'),
            'projet_id' => (string) $r->get('projet_id'),
            'auteur' => (string) $r->get('auteur'),
            'du' => (string) $r->get('du'),
            'au' => (string) $r->get('au'),
            'tri' => in_array($r->get('tri'), ['date_asc', 'nom', 'date_desc'], true) ? $r->get('tri') : 'date_desc',
        ];
        // Identifiant de connexion glissé dans la recherche par le navigateur : ce n'est pas une recherche
        if ($f['q'] !== '' && in_array(Str::lower($f['q']), array_filter([Str::lower((string) $user->email), Str::lower((string) ($user->username ?? ''))]), true)) $f['q'] = '';

        $lignes = collect();
        if ($f['source'] !== 'productions') $lignes = $lignes->concat($this->documents($f));
        if ($f['source'] !== 'documents' && ($f['format'] === '' || $f['format'] === 'Word')) $lignes = $lignes->concat($this->productions($user, $f));

        // Filtres communs aux deux origines
        $lignes = $lignes->filter(function ($l) use ($f) {
            if ($f['categorie'] !== '' && $l['categorie'] !== $f['categorie']) return false;
            if ($f['format'] !== '' && $l['format'] !== $f['format']) return false;
            if ($f['projet_id'] !== '' && (string) $l['projet_id'] !== $f['projet_id']) return false;
            if ($f['auteur'] !== '' && (string) $l['auteur_id'] !== $f['auteur']) return false;
            if ($f['du'] !== '' && $l['date']->toDateString() < $f['du']) return false;
            if ($f['au'] !== '' && $l['date']->toDateString() > $f['au']) return false;
            if ($f['q'] !== '') {
                $foin = Str::lower(Str::ascii($l['titre'] . ' ' . $l['description'] . ' ' . $l['fichier'] . ' ' . $l['categorie'] . ' ' . $l['projet'] . ' ' . $l['auteur']));
                foreach (preg_split('/\s+/', Str::lower(Str::ascii($f['q']))) as $mot) if (!str_contains($foin, $mot)) return false;
            }
            return true;
        });
        $lignes = match ($f['tri']) {
            'nom' => $lignes->sortBy(fn($l) => Str::lower(Str::ascii($l['titre']))),
            'date_asc' => $lignes->sortBy(fn($l) => $l['date']->format('Ymd') . sprintf('%010d', $l['id'])),
            default => $lignes->sortByDesc(fn($l) => $l['date']->format('Ymd') . sprintf('%010d', $l['id'])),
        };

        $page = LengthAwarePaginator::resolveCurrentPage();
        $pagine = new LengthAwarePaginator($lignes->slice(($page - 1) * 25, 25)->values(), $lignes->count(), 25, $page,
            ['path' => $r->url(), 'query' => $r->query()]);

        $categories = Schema::hasTable('categories_documentaires') ? CategorieDocumentaire::orderBy('libelle')->pluck('libelle') : collect();
        $categoriesFiltre = $categories->concat(['Compte rendu de réunion', 'Rapport de review'])->unique()->sort()->values();
        $projets = Projet::orderBy('libelle')->get(['id', 'libelle', 'statut']);
        $auteurs = User::whereIn('id', RessourceDocumentaire::whereNotNull('depose_par')->distinct()->pluck('depose_par')
            ->merge(CompteRendu::where('statut', 'confirme')->distinct()->pluck('redacteur_id')))->orderBy('name')->get();
        $peutDeposer = !$user->aRole('invite');
        $estPilote = $user->estPilote();
        // Les pilotes voient tout : seuls les autres rôles se cochent
        $rolesAcces = Role::whereNotIn('code', self::ROLES_PILOTES)->orderBy('libelle')->get(['code', 'libelle']);
        $personnesAcces = User::where('actif', true)->whereNotIn('role', self::ROLES_PILOTES)->orderBy('name')->get();
        // Visibilité de chaque catégorie, affichée au déposant quand il la choisit
        $visibiliteCategories = $categories->mapWithKeys(fn($c) => [$c => ($rg = CategorieDocumentaire::regle($c)) ? 'Accès restreint : ' . RessourceDocumentaire::qui($rg['roles'], $rg['users']) : 'Tous les collaborateurs']);
        return view('ressources.index', compact('pagine', 'f', 'categories', 'categoriesFiltre', 'projets', 'auteurs', 'peutDeposer', 'estPilote', 'rolesAcces', 'personnesAcces', 'visibiliteCategories'));
    }

    /** Documents déposés, mis à la forme commune des lignes. */
    private function documents(array $f)
    {
        if (!Schema::hasTable('ressources_documentaires')) return collect();
        $user = auth()->user();
        return RessourceDocumentaire::with(['projet', 'deposant'])->get()->filter(fn($d) => $d->visiblePar($user))->map(fn($d) => [
            'genre' => 'document', 'id' => $d->id, 'titre' => $d->titre, 'description' => (string) $d->description,
            'fichier' => $d->nom_original, 'categorie' => $d->categorie, 'format' => $d->format(), 'taille' => $d->taille,
            'date' => $d->date_document, 'projet_id' => $d->projet_id, 'projet' => $d->projet?->libelle,
            'auteur_id' => $d->depose_par, 'auteur' => $d->deposant?->nomComplet(),
            'ouvrir' => $d->estApercu() ? route('ressources.apercu', $d) : null,
            'telecharger' => route('ressources.telecharger', $d),
            'modifiable' => $user->estPilote() || (int) $d->depose_par === (int) $user->id,
            'restreint' => $d->estRestreint(), 'acces' => $d->libelleAcces(),
            'modele' => $d,
        ]);
    }

    /**
     * Productions de la solution : comptes rendus validés (réunions, rapports de review), avec la même visibilité
     * que la liste des comptes rendus. Rapports de review : les membres du projet, ou ceux que le pilote a choisis à la publication.
     */
    private function productions(User $user, array $f)
    {
        $q = CompteRendu::with(['redacteur', 'sprint.projet'])->where('statut', 'confirme')
            ->whereIn('type', ['reunion_ordinaire', 'reunion_extraordinaire', 'demo_sprint']);
        if (!$user->estPilote() && !$user->aRole('direction')) {
            $q->where(fn($w) => $w->where('type', '!=', 'demo_sprint')
                ->when(\Illuminate\Support\Facades\Schema::hasColumn('comptes_rendus', 'acces'), fn($x) => $x->orWhereIn('acces', ['tous', 'restreint']))
                ->orWhereHas('sprint.projet', fn($p) => $p->where('responsable_projet_id', $user->id)
                    ->orWhereHas('collaborateurs', fn($c) => $c->where('user_id', $user->id)->where('actif', true))));
        }
        return $q->get()->filter(fn($cr) => $cr->verrouPermet($user))->map(function ($cr) {
            $reunion = $cr->estReunion();
            $projet = $cr->sprint?->projet;
            $d = $cr->getDonnees();
            return [
                'genre' => 'production', 'id' => $cr->id, 'titre' => $cr->titre,
                'description' => $reunion ? strip_tags((string) ($d['contexte'] ?? '')) : ($projet ? 'Sprint ' . $cr->sprint?->numero : ''),
                'fichier' => '', 'categorie' => $reunion ? 'Compte rendu de réunion' : 'Rapport de review', 'format' => 'Word', 'taille' => null,
                'date' => $cr->date_reunion, 'projet_id' => $projet?->id, 'projet' => $projet?->libelle,
                'auteur_id' => $cr->redacteur_id, 'auteur' => $cr->redacteur?->nomComplet(),
                'ouvrir' => route('comptes-rendus.show', $cr),
                'telecharger' => route('comptes-rendus.telecharger', $cr),
                'pdf' => route('comptes-rendus.imprimer', [$cr, 'print' => 1]),
                'modifiable' => false,
                'restreint' => $cr->estRestreint(), 'acces' => $cr->libelleAcces(),
            ];
        });
    }

    public function store(Request $r)
    {
        $this->module($r);
        abort_if($r->user()->aRole('invite'), 403);
        $v = $this->valider($r, true);
        $fichier = $r->file('fichier');
        $chemin = $fichier->store('ressources/' . now()->format('Y/m'), self::DISQUE);
        $doc = RessourceDocumentaire::create([
            'titre' => $v['titre'], 'categorie' => $v['categorie'], 'description' => $v['description'] ?? null,
            'projet_id' => $v['projet_id'] ?? null, 'date_document' => $v['date_document'],
            'fichier' => $chemin, 'nom_original' => $fichier->getClientOriginalName(),
            'mime' => $fichier->getMimeType(), 'taille' => $fichier->getSize(), 'depose_par' => $r->user()->id,
        ] + ($r->user()->estPilote() ? $this->acces($v) : ['acces' => 'herite', 'acces_roles' => null, 'acces_users' => null]));
        AuditLog::log('depot', 'ressources', $doc->titre, "{$doc->categorie} · {$doc->nom_original}" . ($doc->estRestreint() ? ' · ' . $doc->libelleAcces() : ''));
        return redirect()->route('ressources.index')->with('succes', "« {$doc->titre} » est disponible dans les ressources.");
    }

    public function update(Request $r, RessourceDocumentaire $ressource)
    {
        $this->autoriserModification($r, $ressource);
        $v = $this->valider($r, false);
        $accesAvant = $ressource->libelleAcces();
        // Seul le pilote change le verrou ; le déposant modifie les informations du document
        $ressource->update(collect($v)->only(['titre', 'categorie', 'description', 'projet_id', 'date_document'])->all() + ['projet_id' => $v['projet_id'] ?? null] + ($r->user()->estPilote() ? $this->acces($v) : []));
        if ($ressource->libelleAcces() !== $accesAvant) AuditLog::log('modification', 'ressources', $ressource->titre, 'visibilité : ' . $ressource->libelleAcces());
        if ($r->hasFile('fichier')) { // nouvelle version du fichier
            $ancien = $ressource->fichier;
            $f = $r->file('fichier');
            $ressource->update(['fichier' => $f->store('ressources/' . now()->format('Y/m'), self::DISQUE), 'nom_original' => $f->getClientOriginalName(), 'mime' => $f->getMimeType(), 'taille' => $f->getSize()]);
            Storage::disk(self::DISQUE)->delete($ancien);
        }
        AuditLog::log('modification', 'ressources', $ressource->titre, $r->hasFile('fichier') ? 'nouvelle version du fichier' : 'informations');
        return redirect()->back()->with('succes', "« {$ressource->titre} » mis à jour.");
    }

    public function destroy(Request $r, RessourceDocumentaire $ressource)
    {
        $this->autoriserModification($r, $ressource);
        $r->validate(['motif_suppression' => 'required|string|min:5']);
        $ressource->delete(); // suppression logique : le fichier est conservé (archives, audit)
        AuditLog::log('suppression', 'ressources', $ressource->titre, $r->motif_suppression);
        return redirect()->back()->with('succes', "« {$ressource->titre} » retiré des ressources.");
    }

    public function apercu(Request $r, RessourceDocumentaire $ressource)
    {
        $this->autoriserLecture($r, $ressource);
        if (!$ressource->estApercu()) return $this->telecharger($r, $ressource);
        abort_unless(Storage::disk(self::DISQUE)->exists($ressource->fichier), 404, 'Fichier introuvable.');
        return response()->file(Storage::disk(self::DISQUE)->path($ressource->fichier), [
            'Content-Type' => $ressource->estPdf() ? 'application/pdf' : $ressource->mime,
            'Content-Disposition' => 'inline; filename="' . addcslashes(Str::ascii($ressource->nom_original), '"\\') . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function telecharger(Request $r, RessourceDocumentaire $ressource)
    {
        $this->autoriserLecture($r, $ressource);
        abort_unless(Storage::disk(self::DISQUE)->exists($ressource->fichier), 404, 'Fichier introuvable.');
        return Storage::disk(self::DISQUE)->download($ressource->fichier, $ressource->nom_original);
    }

    /** Accès au module, réglé par le pilote. */
    private function module(Request $r): void
    {
        abort_unless($r->user()->accesRessources(), 403, "L'accès aux ressources documentaires ne vous est pas ouvert. Adressez-vous au pilote.");
    }

    private function autoriserLecture(Request $r, RessourceDocumentaire $d): void
    {
        $this->module($r);
        abort_unless($d->visiblePar($r->user()), 403, "Ce document est en accès restreint : vous n'êtes pas autorisé à le consulter.");
    }

    /** Verrou choisi par le pilote : selon la catégorie, tous, ou restreint à des rôles et/ou des personnes. */
    private function acces(array $v): array
    {
        return RessourceDocumentaire::verrouDepuis($v);
    }

    private function autoriserModification(Request $r, RessourceDocumentaire $d): void
    {
        $this->autoriserLecture($r, $d);
        abort_unless($r->user()->estPilote() || (int) $d->depose_par === (int) $r->user()->id, 403, 'Seul le déposant ou un pilote peut modifier ce document.');
    }

    /* ─── Droits de visualisation, gérés par le pilote ─── */

    private function pilote(Request $r): void
    {
        abort_unless($r->user()->estPilote(), 403, 'Seul le pilote gère les droits des ressources.');
    }

    /** Verrou appliqué en une fois à une sélection de documents. */
    public function accesGroupe(Request $r)
    {
        $this->pilote($r);
        $v = $r->validate([
            'ids' => 'nullable|array', 'ids.*' => 'integer|exists:ressources_documentaires,id',
            'crs' => 'nullable|array', 'crs.*' => 'integer|exists:comptes_rendus,id',
            'acces' => 'required|in:herite,tous,restreint',
            'acces_roles' => 'nullable|array', 'acces_roles.*' => 'string|exists:roles,code',
            'acces_users' => 'nullable|array', 'acces_users.*' => 'integer|exists:users,id',
        ]);
        // Documents déposés et productions internes (comptes rendus validés)
        $docs = RessourceDocumentaire::whereIn('id', $v['ids'] ?? [])->get()
            ->concat(CompteRendu::whereIn('id', $v['crs'] ?? [])->where('statut', 'confirme')->get());
        if ($docs->isEmpty()) return back()->with('erreur', 'Cochez au moins un document.');
        foreach ($docs as $d) $d->forceFill($this->acces($v))->save();
        $libelle = $docs->first()?->libelleAcces();
        AuditLog::log('modification', 'ressources', $docs->count() . ' document(s)', 'visibilité : ' . ($v['acces'] === 'herite' ? 'selon la catégorie' : $libelle));
        return back()->with('succes', "Visibilité mise à jour pour {$docs->count()} document(s).");
    }

    /** Page des droits : accès au module (rôles, personnes) et visibilité par catégorie. */
    public function droits(Request $r)
    {
        $this->pilote($r);
        $roles = Role::orderBy('libelle')->get();
        $personnes = User::where('actif', true)->orderBy('name')->get();
        $categories = CategorieDocumentaire::orderBy('libelle')->get();
        $nbParCategorie = RessourceDocumentaire::selectRaw('categorie, count(*) n')->groupBy('categorie')->pluck('n', 'categorie');
        $verrouilles = RessourceDocumentaire::where('acces', '!=', 'herite')->count()
            + CompteRendu::where('statut', 'confirme')->where('acces', '!=', 'herite')->count();
        $productions = CategorieProduction::orderBy('libelle')->get();
        $parType = CompteRendu::where('statut', 'confirme')->selectRaw('type, count(*) n')->groupBy('type')->pluck('n', 'type');
        foreach (CategorieProduction::TYPES as $lib => $types) $nbParCategorie[$lib] = collect($types)->sum(fn($t) => $parType[$t] ?? 0);
        $rolesAcces = $roles->whereNotIn('code', self::ROLES_PILOTES)->values();
        $personnesAcces = $personnes->whereNotIn('role', self::ROLES_PILOTES)->values();
        return view('ressources.droits', compact('roles', 'personnes', 'categories', 'productions', 'nbParCategorie', 'verrouilles', 'rolesAcces', 'personnesAcces'));
    }

    /** Accès au module : par rôle, puis exception par personne (selon le rôle / autorisé / refusé). */
    public function enregistrerModule(Request $r)
    {
        $this->pilote($r);
        $v = $r->validate([
            'roles' => 'nullable|array', 'roles.*' => 'string|exists:roles,code',
            'personnes' => 'nullable|array', 'personnes.*' => 'nullable|in:role,oui,non',
        ]);
        $ouverts = $v['roles'] ?? [];
        foreach (Role::whereNotIn('code', self::ROLES_PILOTES)->get() as $role) {
            $role->update(['acces_ressources' => in_array($role->code, $ouverts, true)]);
        }
        foreach ($v['personnes'] ?? [] as $id => $choix) {
            $u = User::find($id);
            if (!$u || $u->estPilote()) continue;
            $val = match ($choix) { 'oui' => true, 'non' => false, default => null };
            if ($u->acces_ressources !== $val) $u->forceFill(['acces_ressources' => $val])->save();
        }
        Role::oublierAcces();
        $fermes = Role::where('acces_ressources', false)->pluck('libelle')->join(', ');
        AuditLog::log('modification', 'ressources', 'Accès au module', $fermes !== '' ? "fermé à : {$fermes}" : 'ouvert à tous les rôles');
        return back()->with('succes', 'Accès au module Ressources enregistré.');
    }

    /** Règle de visibilité d'une catégorie : aucune case cochée = tous les collaborateurs. */
    public function regleCategorie(Request $r, CategorieDocumentaire $categorie)
    {
        return $this->appliquerRegle($r, $categorie);
    }

    /** Règle d'une catégorie de productions internes (comptes rendus de réunion, rapports de review). */
    public function regleProduction(Request $r, CategorieProduction $categorie)
    {
        return $this->appliquerRegle($r, $categorie);
    }

    private function appliquerRegle(Request $r, CategorieDocumentaire|CategorieProduction $categorie)
    {
        $this->pilote($r);
        $v = $r->validate([
            'acces' => 'required|in:tous,restreint',
            'acces_roles' => 'nullable|array', 'acces_roles.*' => 'string|exists:roles,code',
            'acces_users' => 'nullable|array', 'acces_users.*' => 'integer|exists:users,id',
        ]);
        $restreint = $v['acces'] === 'restreint';
        $roles = $restreint ? array_values(array_unique($v['acces_roles'] ?? [])) : [];
        $users = $restreint ? array_values(array_unique(array_map('intval', $v['acces_users'] ?? []))) : [];
        if ($restreint && !$roles && !$users) return back()->with('erreur', 'Cochez au moins un rôle ou une personne, ou choisissez « Tous les collaborateurs ».');
        $categorie->update(['acces_roles' => $roles ?: null, 'acces_users' => $users ?: null]);
        CategorieDocumentaire::oublierRegles();
        AuditLog::log('modification', 'ressources', "Catégorie {$categorie->libelle}", 'visibilité : ' . $categorie->libelleAcces());
        return back()->with('succes', "Visibilité de la catégorie « {$categorie->libelle} » enregistrée.");
    }

    private function valider(Request $r, bool $creation): array
    {
        return $r->validate([
            'fichier' => ($creation ? 'required' : 'nullable') . '|file|max:' . self::TAILLE_MAX_KO . '|mimes:' . self::EXTENSIONS,
            'titre' => 'required|string|max:255',
            'categorie' => 'required|string|max:60',
            'description' => 'nullable|string|max:2000',
            'projet_id' => 'nullable|exists:projets,id',
            'date_document' => 'required|date',
            'acces' => 'nullable|in:herite,tous,restreint',
            'acces_roles' => 'nullable|array', 'acces_roles.*' => 'string|exists:roles,code',
            'acces_users' => 'nullable|array', 'acces_users.*' => 'integer|exists:users,id',
        ], [
            'fichier.max' => 'Le fichier dépasse ' . (self::TAILLE_MAX_KO / 1024) . ' Mo.',
            'fichier.mimes' => 'Format non accepté (PDF, Word, Excel, PowerPoint, image, texte ou ZIP).',
        ], ['date_document' => 'date du document', 'categorie' => 'catégorie']);
    }
}
