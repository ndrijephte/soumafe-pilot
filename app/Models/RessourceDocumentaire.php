<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Document déposé dans le centre de ressources documentaires. */
class RessourceDocumentaire extends Model
{
    use SoftDeletes, Concerns\VerrouRessource;

    protected $table = 'ressources_documentaires';
    protected $fillable = ['titre', 'categorie', 'description', 'projet_id', 'date_document', 'fichier', 'nom_original', 'mime', 'taille', 'depose_par', 'acces', 'acces_roles', 'acces_users'];
    protected $casts = ['date_document' => 'date', 'acces_roles' => 'array', 'acces_users' => 'array'];

    /** Verrou fixé par le pilote : « herite » (règle de la catégorie, par défaut), « tous » ou « restreint ». */
    public const MODES = ['herite' => 'Selon la catégorie', 'tous' => 'Tous les collaborateurs', 'restreint' => 'Accès restreint'];

    public function categorieRessource(): ?string { return $this->categorie; }
    public function auteurRessource(): ?int { return $this->depose_par; }

    /** Les pilotes voient tout ; les autres selon l'accès au module, puis le verrou (le déposant voit toujours son document). */
    public function visiblePar(User $u): bool
    {
        return $u->estPilote() || ($u->accesRessources() && $this->verrouPermet($u));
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
