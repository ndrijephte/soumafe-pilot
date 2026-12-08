<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Document déposé dans le centre de ressources documentaires. */
class RessourceDocumentaire extends Model
{
    use SoftDeletes;

    protected $table = 'ressources_documentaires';
    protected $fillable = ['titre', 'categorie', 'description', 'projet_id', 'date_document', 'fichier', 'nom_original', 'mime', 'taille', 'depose_par', 'acces', 'acces_roles', 'acces_users'];
    protected $casts = ['date_document' => 'date', 'acces_roles' => 'array', 'acces_users' => 'array'];

    /** Document verrouillé : visible seulement par les rôles et personnes choisis. */
    public function estRestreint(): bool { return ($this->acces ?? 'tous') === 'restreint'; }

    /** Le déposant et les administrateurs voient toujours le document ; sinon selon le verrou. */
    public function visiblePar(User $u): bool
    {
        if (!$this->estRestreint() || $u->estAdmin() || (int) $this->depose_par === (int) $u->id) return true;
        return in_array($u->role, $this->acces_roles ?? [], true) || in_array((int) $u->id, array_map('intval', $this->acces_users ?? []), true);
    }

    /** Qui peut voir le document, en clair (infobulle du cadenas). */
    public function libelleAcces(): string
    {
        if (!$this->estRestreint()) return 'Visible par tous les collaborateurs';
        $roles = Role::whereIn('code', $this->acces_roles ?? [])->pluck('libelle');
        $noms = User::whereIn('id', $this->acces_users ?? [])->get()->map(fn($u) => $u->nomComplet());
        $qui = $roles->concat($noms)->filter()->join(', ');
        return 'Accès restreint : ' . ($qui !== '' ? $qui . ', ' : '') . 'le déposant et les administrateurs';
    }

    public function projet(): BelongsTo { return $this->belongsTo(Projet::class); }
    public function deposant(): BelongsTo { return $this->belongsTo(User::class, 'depose_par'); }

    public function extension(): string { return strtolower(pathinfo($this->nom_original, PATHINFO_EXTENSION)); }
    public function estPdf(): bool { return $this->mime === 'application/pdf' || $this->extension() === 'pdf'; }
    public function estImage(): bool { return str_starts_with((string) $this->mime, 'image/'); }
    public function estApercu(): bool { return $this->estPdf() || $this->estImage(); }

    /** Format court affiché dans les listes : PDF, Word, Excel… */
    public function format(): string
    {
        return match ($this->extension()) {
            'pdf' => 'PDF', 'doc', 'docx', 'odt', 'rtf' => 'Word', 'xls', 'xlsx', 'ods', 'csv' => 'Excel',
            'ppt', 'pptx', 'odp' => 'PowerPoint', 'jpg', 'jpeg', 'png', 'webp', 'gif' => 'Image', 'zip' => 'Archive', 'txt' => 'Texte',
            default => strtoupper($this->extension() ?: '?'),
        };
    }

    public static function tailleLisible(int $octets): string
    {
        return $octets >= 1048576 ? number_format($octets / 1048576, 1, ',', ' ') . ' Mo' : max(1, (int) round($octets / 1024)) . ' Ko';
    }
}
