<?php
namespace App\Http\Controllers;

use App\Models\{AuditLog, CategorieDocumentaire, CompteRendu, Projet, RessourceDocumentaire, Role, User};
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
    public const EXTENSIONS = 'pdf,doc,docx,odt,rtf,xls,xlsx,ods,csv,ppt,pptx,odp,txt,jpg,jpeg,png,webp,zip';
    public const TAILLE_MAX_KO = 20480;
    /** Familles de formats proposées au filtre. */
    public const FORMATS = ['PDF', 'Word', 'Excel', 'PowerPoint', 'Image', 'Archive', 'Texte'];

    public function index(Request $r)
    {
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
        // Administrateurs et chargés des opérations voient tout : seuls les autres rôles se cochent
        $rolesAcces = Role::whereNotIn('code', ['administrateur', 'charge_operations'])->orderBy('libelle')->get(['code', 'libelle']);
        $personnesAcces = User::where('actif', true)->orderBy('name')->get();
        return view('ressources.index', compact('pagine', 'f', 'categories', 'categoriesFiltre', 'projets', 'auteurs', 'peutDeposer', 'rolesAcces', 'personnesAcces'));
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
            'restreint' => $d->estRestreint(), 'acces' => $d->estRestreint() ? $d->libelleAcces() : null,
            'modele' => $d,
        ]);
    }

    /**
     * Productions de la solution : comptes rendus validés (réunions, rapports de review), avec la même visibilité
     * que la liste des comptes rendus (rapports de review réservés aux membres du projet).
     */
    private function productions(User $user, array $f)
    {
        $q = CompteRendu::with(['redacteur', 'sprint.projet'])->where('statut', 'confirme')
            ->whereIn('type', ['reunion_ordinaire', 'reunion_extraordinaire', 'demo_sprint']);
        if (!$user->estPilote() && !$user->aRole('direction')) {
            $q->where(fn($w) => $w->where('type', '!=', 'demo_sprint')
                ->orWhereHas('sprint.projet', fn($p) => $p->where('responsable_projet_id', $user->id)
                    ->orWhereHas('collaborateurs', fn($c) => $c->where('user_id', $user->id)->where('actif', true))));
        }
        return $q->get()->map(function ($cr) {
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
            ];
        });
    }

    public function store(Request $r)
    {
        abort_if($r->user()->aRole('invite'), 403);
        $v = $this->valider($r, true);
        $fichier = $r->file('fichier');
        $chemin = $fichier->store('ressources/' . now()->format('Y/m'), self::DISQUE);
        $doc = RessourceDocumentaire::create([
            'titre' => $v['titre'], 'categorie' => $v['categorie'], 'description' => $v['description'] ?? null,
            'projet_id' => $v['projet_id'] ?? null, 'date_document' => $v['date_document'],
            'fichier' => $chemin, 'nom_original' => $fichier->getClientOriginalName(),
            'mime' => $fichier->getMimeType(), 'taille' => $fichier->getSize(), 'depose_par' => $r->user()->id,
        ] + $this->acces($v));
        AuditLog::log('depot', 'ressources', $doc->titre, "{$doc->categorie} · {$doc->nom_original}" . ($doc->estRestreint() ? ' · ' . $doc->libelleAcces() : ''));
        return redirect()->route('ressources.index')->with('succes', "« {$doc->titre} » est disponible dans les ressources.");
    }

    public function update(Request $r, RessourceDocumentaire $ressource)
    {
        $this->autoriserModification($r, $ressource);
        $v = $this->valider($r, false);
        $accesAvant = $ressource->libelleAcces();
        $ressource->update(collect($v)->only(['titre', 'categorie', 'description', 'projet_id', 'date_document'])->all() + ['projet_id' => $v['projet_id'] ?? null] + $this->acces($v));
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

    private function autoriserLecture(Request $r, RessourceDocumentaire $d): void
    {
        abort_unless($d->visiblePar($r->user()), 403, "Ce document est en accès restreint : vous n'êtes pas autorisé à le consulter.");
    }

    /** Verrou choisi dans le formulaire : tous, ou restreint à des rôles et/ou des personnes. */
    private function acces(array $v): array
    {
        $restreint = ($v['acces'] ?? 'tous') === 'restreint';
        return [
            'acces' => $restreint ? 'restreint' : 'tous',
            'acces_roles' => $restreint ? array_values(array_unique($v['acces_roles'] ?? [])) : null,
            'acces_users' => $restreint ? array_values(array_unique(array_map('intval', $v['acces_users'] ?? []))) : null,
        ];
    }

    private function autoriserModification(Request $r, RessourceDocumentaire $d): void
    {
        $this->autoriserLecture($r, $d);
        abort_unless($r->user()->estPilote() || (int) $d->depose_par === (int) $r->user()->id, 403, 'Seul le déposant ou un pilote peut modifier ce document.');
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
            'acces' => 'nullable|in:tous,restreint',
            'acces_roles' => 'nullable|array', 'acces_roles.*' => 'string|exists:roles,code',
            'acces_users' => 'nullable|array', 'acces_users.*' => 'integer|exists:users,id',
        ], [
            'fichier.max' => 'Le fichier dépasse ' . (self::TAILLE_MAX_KO / 1024) . ' Mo.',
            'fichier.mimes' => 'Format non accepté (PDF, Word, Excel, PowerPoint, image, texte ou ZIP).',
        ], ['date_document' => 'date du document', 'categorie' => 'catégorie']);
    }
}
