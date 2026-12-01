<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Fichier introuvable</title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f8fafc;color:#334155}
.bloc{max-width:440px;padding:28px 30px;text-align:center}
h1{font-size:16px;font-weight:600;color:#0f172a;margin:0 0 8px}
p{font-size:13px;line-height:1.55;margin:0 0 6px}
.nom{color:#64748b;font-size:12px;word-break:break-all}
svg{width:34px;height:34px;color:#94a3b8;margin-bottom:10px}
</style>
</head>
<body>
<div class="bloc">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9.5" y1="12.5" x2="14.5" y2="17.5"/><line x1="14.5" y1="12.5" x2="9.5" y2="17.5"/></svg>
    <h1>Fichier introuvable sur le serveur</h1>
    <p>Le document « {{ $document->libelle }} » est bien enregistré, mais son fichier n'est plus présent dans le stockage.</p>
    <p class="nom">{{ $document->nom_original }}@if($document->created_at) · déposé le {{ $document->created_at->format('d/m/Y') }}@endif</p>
    <p>Renouvelez le document pour joindre à nouveau le fichier, ou signalez-le à l'administrateur.</p>
</div>
</body>
</html>
