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
    protected $fillable = ['titre', 'categorie', 'description', 'projet_id', 'date_document', 'fichier', 'nom_original', 'mime', 'taille', 'depose_par'];
    protected $casts = ['date_document' => 'date'];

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
