<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AuditLog extends Model
{
    public $timestamps = false;
    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id', 'user_name', 'action', 'module', 'cible', 'details', 'ip_address', 'created_at',
    ];

    protected $casts = ['created_at' => 'datetime'];

    /** Champs techniques jamais repris dans le détail d'une modification. */
    private const IGNORES = ['id', 'created_at', 'updated_at', 'deleted_at', 'remember_token', 'valide_le', 'valide_par', 'cree_par'];

    /** Libellés des champs les plus courants (les autres : nom du champ mis en forme). */
    private const LIBELLES = [
        'name' => 'Nom', 'prenom' => 'Prénom', 'email' => 'E-mail', 'password' => 'Mot de passe', 'role' => 'Rôle',
        'pole_id' => 'Pôle', 'profil_mesure' => 'Profil de mesure', 'actif' => 'Actif', 'delegation_parc' => 'Délégation parc',
        'titre_poste' => 'Poste', 'vehicule_id' => 'Véhicule', 'chauffeur_id' => 'Chauffeur', 'chauffeur' => 'Chauffeur',
        'montant' => 'Montant', 'recette' => 'Recette', 'objectif' => 'Objectif', 'cout' => 'Coût', 'cout_reel' => 'Coût réel',
        'date' => 'Date', 'date_depense' => 'Date', 'date_ressource' => 'Date', 'date_infraction' => 'Date', 'date_paiement' => 'Date de paiement',
        'date_declaration' => 'Déclarée le', 'date_cloture' => 'Clôturée le', 'date_debut_intervention' => 'Début d\'intervention',
        'type' => 'Type', 'type_depense' => 'Type', 'type_ressource' => 'Type', 'type_echeance' => 'Type', 'type_jour' => 'Type de jour',
        'statut' => 'Statut', 'urgence' => 'Urgence', 'diagnostic' => 'Diagnostic', 'decision' => 'Décision', 'description' => 'Description',
        'observations' => 'Observations', 'commentaire' => 'Commentaire', 'fournisseur' => 'Fournisseur', 'moyen_paiement' => 'Paiement',
        'caisse_source' => 'Caisse', 'caisse_destination' => 'Caisse', 'source' => 'Source', 'lieu' => 'Lieu',
        'derniere_realisation' => 'Dernière réalisation', 'prochaine_echeance' => 'Prochaine échéance', 'kilometrage' => 'Kilométrage',
        'immatriculation' => 'Immatriculation', 'categorie' => 'Catégorie', 'marque' => 'Marque', 'modele' => 'Modèle',
        'numero_chassis' => 'Châssis', 'nombre_places' => 'Places', 'proprietaire' => 'Propriétaire', 'chauffeur_affecte' => 'Chauffeur affecté',
        'objectif_recette' => 'Objectif de recette', 'date_mise_en_service' => 'Mise en service', 'telephone' => 'Téléphone',
        'numero_permis' => 'Permis', 'numero_cni' => 'CNI', 'adresse' => 'Adresse', 'date_naissance' => 'Naissance',
        'date_embauche' => 'Embauche', 'personne_contact' => 'Contact', 'motif_absence' => 'Motif', 'justification_valable' => 'Justification valable',
        'heure_arrivee' => 'Arrivée', 'heure_depart' => 'Départ', 'motif_retard' => 'Motif de retard', 'motif_depart' => 'Motif de départ',
        'motif_correction' => 'Motif de correction', 'libelle' => 'Libellé', 'code' => 'Code',
    ];

    /**
     * Enregistrer une action d'audit.
     */
    public static function log(string $action, string $module, ?string $cible = null, ?string $details = null): void
    {
        if (!Schema::hasTable('audit_logs')) return;

        $details = self::texte($details);
        // Colonnes limitées (action 30, module 50, cible 100) : un texte long est coupé et conservé en entier dans « details »
        if ($cible !== null && mb_strlen($cible) > 100) {
            $details = trim($cible . ($details ? "\n" . $details : ''));
            $cible = mb_substr($cible, 0, 99) . '…';
        }
        $user = auth()->user();
        static::create([
            'user_id'    => $user?->id,
            'user_name'  => mb_substr($user ? ($user->nomComplet() ?: $user->name) : (app()->runningInConsole() ? 'Système' : 'Anonyme'), 0, 100),
            'action'     => mb_substr($action, 0, 30),
            'module'     => mb_substr($module, 0, 50),
            'cible'      => $cible,
            'details'    => $details,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * Ce qui a réellement changé lors du dernier enregistrement du modèle : « Montant : 20 000 F → 25 000 F ; Statut : … ».
     * À appeler juste après update()/save().
     */
    public static function ecarts(Model $m, array $libelles = [], array $ignorer = []): string
    {
        $avant = method_exists($m, 'getPrevious') ? $m->getPrevious() : [];
        $lignes = [];
        foreach ($m->getChanges() as $champ => $apres) {
            if (in_array($champ, self::IGNORES, true) || in_array($champ, $ignorer, true)) continue;
            $libelle = $libelles[$champ] ?? self::LIBELLES[$champ] ?? ucfirst(str_replace('_', ' ', $champ));
            if ($champ === 'password') { $lignes[] = 'Mot de passe réinitialisé'; continue; }
            $a = self::valeur($champ, $avant[$champ] ?? null);
            $b = self::valeur($champ, $apres);
            if ($a !== $b) $lignes[] = "{$libelle} : {$a} → {$b}";
        }
        return $lignes ? implode(' ; ', $lignes) : 'Aucun changement';
    }

    /** Montant lisible : 25 000 F. */
    public static function f($montant): string
    {
        return number_format((float) $montant, 0, ',', ' ') . ' F';
    }

    /** Valeur lisible d'un champ (montants, dates, personnes, véhicules, oui/non). */
    private static function valeur(string $champ, $v): string
    {
        if ($v === null || $v === '') return '—';
        if ($v instanceof \DateTimeInterface) return $v->format('d/m/Y');
        if (is_bool($v) || in_array($champ, ['actif', 'delegation_parc', 'justification_valable'], true)) return $v ? 'oui' : 'non';
        if ($champ === 'vehicule_id') return Vehicule::find($v)?->immatriculation ?? "#{$v}";
        if ($champ === 'chauffeur_id') { $c = Chauffeur::find($v); return $c ? trim("{$c->prenom} {$c->nom}") : "#{$v}"; }
        if (in_array($champ, ['user_id', 'corrige_par', 'intervenant_id'], true)) return User::find($v)?->nomComplet() ?? "#{$v}";
        if ($champ === 'pole_id') return Pole::find($v)?->libelle ?? "#{$v}";
        if (is_numeric($v) && preg_match('/montant|cout|recette|objectif|deficit|solde/', $champ)) return self::f($v);
        if (preg_match('/^\d{4}-\d{2}-\d{2}( 00:00:00)?$/', (string) $v)) return \Carbon\Carbon::parse($v)->format('d/m/Y');
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', (string) $v)) return substr($v, 0, 5);
        if (in_array($champ, ['statut', 'urgence', 'categorie', 'type', 'type_depense', 'type_ressource', 'type_echeance', 'moyen_paiement', 'caisse_source', 'caisse_destination', 'role'], true)) {
            return ucfirst(str_replace('_', ' ', (string) $v));
        }
        return mb_strimwidth(trim((string) $v), 0, 80, '…');
    }

    /** Texte brut : le HTML saisi (notifications) est ramené à du texte lisible. */
    private static function texte(?string $t): ?string
    {
        if ($t === null || !preg_match('/<[a-z\/][^>]*>/i', $t)) return $t;
        $t = preg_replace('/<\s*(br|\/p|\/li|\/div|\/h\d)\s*\/?>/i', "\n", $t);
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace("/\n{2,}/", "\n", preg_replace('/[ \t]+/', ' ', $t)));
    }

    /** Navigateur et système, d'après l'agent utilisateur (pour les connexions). */
    public static function poste(): string
    {
        $ua = (string) request()->userAgent();
        $nav = match (true) {
            str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'OPR/') => 'Opera', str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome', str_contains($ua, 'Safari/') => 'Safari', default => 'Navigateur inconnu',
        };
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android', str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows', str_contains($ua, 'Mac OS') => 'macOS', str_contains($ua, 'Linux') => 'Linux', default => 'système inconnu',
        };
        return "{$nav} · {$os}";
    }
}
