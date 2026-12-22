@extends('layouts.app')
@section('sousTitre', 'Gestion du parc')
@section('titre', 'Parc automobile')
@push('styles')
<style>
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(128px,1fr));gap:10px;margin-bottom:16px}
.kpi{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:11px 13px;transition:transform .15s,box-shadow .15s}
.kpi:hover{transform:translateY(-2px);box-shadow:0 4px 14px rgba(0,0,0,.06)}
.kpi .lbl{font-size:11px;color:var(--gris);text-transform:uppercase;letter-spacing:.4px}
.kpi .val{font-size:22px;font-weight:700;color:var(--bleu);margin:3px 0 2px}
.kpi .sub{font-size:11px;color:var(--gris)}
.tab-bar{display:flex;gap:0;border-bottom:2px solid var(--bord);margin-bottom:0;overflow-x:auto;scrollbar-width:none}
.tab-bar::-webkit-scrollbar{display:none}
.tab-btn{padding:10px 18px;font-size:13px;font-weight:600;color:var(--gris);background:none;border:none;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-2px;display:flex;align-items:center;gap:6px;white-space:nowrap;transition:all .15s}
.tab-btn:hover{color:var(--bleu);background:#f8fafc}
.tab-btn.actif{color:#fff;background:var(--accent);border-bottom-color:var(--accent);border-radius:8px 8px 0 0}
.tab-btn svg{width:16px;height:16px}
.tab-panel{display:none}
/* Navigation : espaces soulignés (comme les onglets du système), puis sous-onglets de l'espace */
.parc-nav{margin-bottom:16px}
.parc-nav .espaces{display:flex;gap:0;border-bottom:2px solid var(--bord)}
.parc-nav .espace{display:inline-flex;align-items:center;gap:7px;padding:9px 18px;font-size:13.5px;font-weight:600;color:var(--gris);background:none;border:none;border-bottom:2px solid transparent;margin-bottom:-2px;cursor:pointer;font-family:inherit;transition:color .15s,border-color .15s}
.parc-nav .espace svg{width:16px;height:16px}
.parc-nav .espace:hover{color:var(--accent)}
.parc-nav .espace.actif{color:var(--accent);border-bottom-color:var(--accent)}
.parc-nav .espace .pill{font-size:10.5px}
.parc-nav .sous-onglets{display:none;flex-wrap:wrap;gap:6px;margin-top:12px;border:none;overflow:visible}
.parc-nav .sous-onglets.actif{display:flex}
.parc-nav .sous-onglets .tab-btn{padding:5px 12px;font-size:12.5px;font-weight:600;color:#475569;background:#fff;border:1px solid var(--bord);border-radius:8px;margin:0;gap:6px}
.parc-nav .sous-onglets .tab-btn svg{width:14px;height:14px}
.parc-nav .sous-onglets .tab-btn:hover{color:var(--accent);border-color:#9fbfe0;background:#fff}
.parc-nav .sous-onglets .tab-btn.actif{color:#fff;background:var(--accent);border-color:var(--accent);border-radius:8px}
.parc-nav .sous-onglets .tab-btn.actif .pill{background:rgba(255,255,255,.22);color:#fff}
@media(max-width:600px){.parc-nav .espace{padding:8px 10px;font-size:12.5px}}
/* Accueil « Aujourd'hui » : panneaux et tableaux du tableau de bord */
.acc .grille{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-bottom:14px;align-items:start}
.acc .acc-haut{align-items:stretch}
/* Pièces jointes des formulaires (panne, maintenance) */
.pj{margin-top:14px;border-top:1px solid var(--bord);padding-top:10px}
.pj-tete{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.pj-tete>span{font-size:12px;font-weight:600;color:var(--bleu);margin-right:auto}
.pj-tete em{font-style:normal;font-weight:400;color:var(--gris);margin-left:4px}
.pj-btn{display:inline-flex!important;align-items:center;gap:5px;margin:0!important;padding:5px 10px;border:1px solid var(--accent);border-radius:8px;color:var(--accent)!important;font-size:12px!important;font-weight:600;cursor:pointer;background:#fff}
.pj-btn:hover{background:#eef5fc}
.pj-liste{display:grid;gap:6px;margin-top:8px}
.pj-item{display:flex;align-items:center;gap:10px;border:1px solid var(--bord);border-radius:10px;padding:6px 8px}
.pj-item img,.pj-ext{flex:none;width:44px;height:44px;border-radius:8px;object-fit:cover}
.pj-ext{display:flex;align-items:center;justify-content:center;background:#2563eb;color:#fff;font-size:9.5px;font-weight:700}
.pj-ext.pdf{background:#dc2626}
/* Fiche véhicule : sobre, couleur réservée aux valeurs et aux points d'état */
#dlg-fiche{width:860px!important}
.fv-tete{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.fv-immat{font-size:19px;font-weight:700;color:var(--bleu);letter-spacing:.3px}
.fv-det{font-size:12.5px;color:#334155;margin-top:4px}
.fv-det span{color:var(--gris)}.fv-det b{font-weight:600}
.fv-obs{font-size:12px;color:var(--gris);font-style:italic;margin-top:4px}
.fv-etat{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:#334155;white-space:nowrap}
.fv-etat:before{content:"";width:7px;height:7px;border-radius:50%;background:#94a3b8}
.fv-etat.ok:before{background:var(--ok)}.fv-etat.warn:before{background:#d97706}.fv-etat.ko:before{background:var(--ko)}.fv-etat.bleu:before{background:var(--accent)}
.fv-etat.mut{color:var(--gris);font-weight:400}
.fv-perf-t{margin:16px 0 6px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gris)}
.fv-perf-t span{font-weight:400;text-transform:none;letter-spacing:0}
.fv-perf{display:grid;grid-template-columns:repeat(5,1fr);border:1px solid var(--bord);border-radius:8px;background:#fff}
.fv-perf>div{padding:10px 12px;border-left:1px solid var(--bord);min-width:0}
.fv-perf>div:first-child{border-left:none}
.fv-perf b{display:block;font-size:16px;font-weight:700;color:var(--bleu);white-space:nowrap}
.fv-perf b.ok{color:var(--ok)}.fv-perf b.warn{color:#b45309}.fv-perf b.ko{color:var(--ko)}
.fv-perf span{display:block;font-size:11px;color:var(--gris);line-height:1.35;margin-top:2px}
.fv-barre{display:block;height:3px;background:#e2e8f0;border-radius:2px;margin-top:6px;overflow:hidden}
.fv-barre i{display:block;height:100%;background:var(--accent)}.fv-barre i.ok{background:var(--ok)}.fv-barre i.ko{background:var(--ko)}.fv-barre i.warn{background:#d97706}
.fv-sig{display:flex;flex-wrap:wrap;gap:6px 18px;margin:10px 0 4px;font-size:12.5px}
.fv-sig a,.fv-sig span{display:inline-flex;align-items:center;gap:6px;color:#334155;text-decoration:none}
.fv-sig a:hover{color:var(--accent);text-decoration:underline}
.fv-sig a:before,.fv-sig span:before{content:"";width:7px;height:7px;border-radius:50%}
.fv-sig .ok:before{background:var(--ok)}.fv-sig .warn:before{background:#d97706}.fv-sig .ko:before{background:var(--ko)}
.fv-onglets{display:flex;gap:4px;box-shadow:inset 0 -1px 0 var(--bord);margin:14px 0 8px;overflow-x:auto;overflow-y:hidden;scrollbar-width:none}
.fv-onglets button{background:none;border:none;border-bottom:2px solid transparent;padding:7px 10px;font-size:12.5px;font-weight:600;color:var(--gris);cursor:pointer;white-space:nowrap}
.fv-onglets button:hover{color:var(--bleu)}
.fv-onglets button.actif{color:var(--accent);border-bottom-color:var(--accent)}
.fv-onglets button span{font-weight:400;font-size:11px;color:var(--gris);margin-left:2px}
.fv-table{overflow-x:auto;max-height:340px;overflow-y:auto}
.fv-table table{width:100%;border-collapse:collapse;font-size:12px}
.fv-table th{position:sticky;top:0;background:#fff;text-align:left;font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;color:var(--gris);padding:6px 8px;border-bottom:1px solid var(--bord)}
.fv-table td{padding:6px 8px;border-bottom:1px solid #f1f5f9;color:#1e293b}
.fv-table tr:hover td{background:#f8fbff}
.fv-table .n{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.fv-table td.ok{color:var(--ok)}.fv-table td.ko{color:var(--ko)}.fv-table td.mut{color:var(--gris)}
.fv-vide,.fv-note{color:var(--gris);font-size:12px;margin:8px 0}
@media(max-width:700px){.fv-perf{grid-template-columns:1fr 1fr}.fv-perf>div{border-left:none;border-top:1px solid var(--bord)}}

.act-btn.rc-encaisser{color:var(--ok)}.act-btn.rc-encaisser:hover{background:#dcfce7}
.act-btn.rc-lever{color:var(--accent)}.act-btn.rc-lever:hover{background:#e6f0fa}
.pj-req{font-weight:600;color:var(--ko);font-size:11px;margin-left:4px}
.pj.pj-manque .pj-btn{border-color:var(--ko);color:var(--ko)!important;box-shadow:0 0 0 3px #fee2e2}
.pj-corps{flex:1;min-width:0}
.pj-nom{font-size:12px;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pj-nom span{color:var(--gris);font-size:11px}
.pj-champs{display:grid;grid-template-columns:150px 1fr;gap:6px;margin-top:4px}
.pj-champs select,.pj-champs input{padding:5px 8px!important;font-size:12px!important}
.pj-retirer{flex:none;border:none;background:none;font-size:18px;color:#94a3b8;cursor:pointer;padding:0 4px}
.pj-retirer:hover{color:var(--ko)}
/* Aperçu sur le même écran : la liste et, à côté, le volet du véhicule ou du chauffeur choisi */
.tab-panel.avec-apx.actif{display:grid;grid-template-columns:minmax(0,1fr) 380px;gap:14px;align-items:start}
.tab-panel.avec-apx>*{grid-column:1}
.tab-panel.avec-apx>.apx-zone{grid-column:2;grid-row:1 / span 20;position:sticky;top:12px}
@media(max-width:1100px){.tab-panel.avec-apx.actif{display:block}.tab-panel.avec-apx>.apx-zone{position:static;margin-bottom:14px}}
.tab-panel.avec-apx #tbl-vehicules th:nth-child(5),.tab-panel.avec-apx #tbl-vehicules td:nth-child(5),.tab-panel.avec-apx #tbl-vehicules th:nth-child(6),.tab-panel.avec-apx #tbl-vehicules td:nth-child(6),
.tab-panel.avec-apx #tbl-chauffeurs th:nth-child(2),.tab-panel.avec-apx #tbl-chauffeurs td:nth-child(2),.tab-panel.avec-apx #tbl-chauffeurs th:nth-child(3),.tab-panel.avec-apx #tbl-chauffeurs td:nth-child(3){display:none}
.tab-panel.avec-apx #tbl-pannes th:nth-child(6),.tab-panel.avec-apx #tbl-pannes td:nth-child(6),.tab-panel.avec-apx #tbl-pannes th:nth-child(7),.tab-panel.avec-apx #tbl-pannes td:nth-child(7),
.tab-panel.avec-apx #tbl-maint th:nth-child(4),.tab-panel.avec-apx #tbl-maint td:nth-child(4),.tab-panel.avec-apx #tbl-maint th:nth-child(6),.tab-panel.avec-apx #tbl-maint td:nth-child(6),.tab-panel.avec-apx #tbl-maint th:nth-child(9),.tab-panel.avec-apx #tbl-maint td:nth-child(9){display:none}
.apx-ligne-clic{cursor:pointer}
.apx-galerie{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:6px}
.apx-vig{margin:0;position:relative;min-width:0}
.apx-vig-img{display:block;width:100%;aspect-ratio:4/3;border-radius:8px;border:1px solid var(--bord);background:#f1f5f9 center/cover no-repeat;cursor:zoom-in;padding:0}
.apx-vig figcaption{font-size:10.5px;color:#475569;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.apx-vig-act{position:absolute;top:5px;right:5px;display:flex;gap:3px;opacity:0;transition:opacity .15s}
.apx-vig:hover .apx-vig-act,.apx-vig:focus-within .apx-vig-act{opacity:1}
.apx-vig-act button,.apx-vig-act a,.apx-doc-act button,.apx-doc-act a{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:7px;border:1px solid var(--bord);background:#fff;color:#475569;cursor:pointer;padding:0;text-decoration:none}
.apx-vig-act button:hover,.apx-vig-act a:hover,.apx-doc-act button:hover,.apx-doc-act a:hover{color:var(--accent);border-color:var(--accent)}
.apx-doc-act{display:flex;gap:4px;flex:none}
@media(hover:none){.apx-vig-act{opacity:1}}
.apx-ligne-clic.apx-actif td{background:#eef5fc!important}
.apx-zone{background:var(--carte);border:1px solid var(--bord);border-radius:12px;overflow:hidden}
.apx-zone[hidden]{display:none}
.acc-apercu.apx-zone{padding:0}
.apx-zone-tete{display:flex;align-items:center;justify-content:space-between;padding:8px 14px;border-bottom:1px solid var(--bord);font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.4px}
.apx-zone-tete button{border:none;background:none;font-size:20px;line-height:1;color:#94a3b8;cursor:pointer;padding:0 2px}
.apx-zone-tete button:hover{color:var(--ko)}
.apx-zone .apx-corps{padding:14px 16px;max-height:calc(100vh - 90px);overflow-y:auto}
.apx-charge{font-size:12.5px;color:var(--gris);padding:18px 0;text-align:center}
.apx-tete{display:flex;align-items:center;gap:12px}
.apx-photo{flex:none;width:52px;height:52px;border-radius:12px;border:1px solid var(--bord);background:#f1f5f9 center/cover no-repeat;cursor:zoom-in;padding:0}
.apx-photo.vide{display:flex;align-items:center;justify-content:center;color:var(--bleu);font-size:15px;font-weight:700;cursor:default;background:#e0ecf8;border:none}
.apx-id{flex:1;min-width:0}
.apx-id strong{display:block;font-size:16px;color:var(--bleu);letter-spacing:.2px}
.apx-id span{display:block;font-size:12px;color:var(--gris);overflow:hidden;text-overflow:ellipsis}
.apx-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin-top:12px}
.apx-stats>div{background:var(--fond);border-radius:8px;padding:7px 8px;display:flex;flex-direction:column;min-width:0}
.apx-stats b{font-size:13.5px;font-weight:700;color:var(--bleu);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.apx-stats span{font-size:10px;color:var(--gris);text-transform:uppercase;letter-spacing:.2px;margin-top:1px;line-height:1.2}
.apx .ok{color:var(--ok)!important}.apx .wa{color:#b45309!important}.apx .ko{color:var(--ko)!important}
.apx-periode{font-size:10.5px;color:#94a3b8;text-align:right;margin-top:3px}
.apx-infos{display:grid;grid-template-columns:1fr 1fr;gap:8px 14px;margin:12px 0 0}
.apx-infos div{min-width:0}
.apx-infos dt{font-size:10.5px;color:var(--gris);text-transform:uppercase;letter-spacing:.3px}
.apx-infos dd{margin:1px 0 0;font-size:12.5px;color:#1e293b;overflow-wrap:anywhere}
.apx-notes{font-size:12px;color:#475569;background:var(--fond);border-radius:8px;padding:8px 10px;margin:10px 0 0}
.apx-section{display:flex;align-items:center;gap:6px;margin:14px 0 6px;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.3px}
.apx-section span{background:#f1f5f9;border-radius:8px;padding:0 6px;font-size:10.5px}
.apx-lien{margin-left:auto;border:none;background:none;color:var(--accent);font-size:12px;font-weight:600;cursor:pointer;padding:0;text-transform:none;letter-spacing:0;font-family:inherit}
.apx-lien.bas{display:block;margin:6px 0 0}
.apx-lien:hover{text-decoration:underline}
.apx-doc{display:flex;align-items:center;gap:10px;width:100%;text-align:left;background:none;border:none;border-top:1px solid var(--bord);padding:7px 2px;font-family:inherit}
.apx-doc:hover{background:#f8fafc}
.apx-doc img,.apx-ext{flex:none;width:36px;height:36px;border-radius:7px;object-fit:cover;border:1px solid var(--bord)}
.apx-ext{display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;color:#fff;background:#2563eb;border:none}
.apx-ext.pdf{background:#dc2626}
.apx-doc-t{flex:1;min-width:0;display:flex;flex-direction:column}
.apx-doc-t b{font-size:12.5px;font-weight:600;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.apx-doc-t span{font-size:11px;color:var(--gris)}
.apx-vide{font-size:12px;color:var(--gris);margin:2px 0 0}
.apx-plus{margin-top:14px;border-top:1px solid var(--bord);padding-top:10px}
.apx-plus summary{font-size:12.5px;font-weight:600;color:var(--accent);cursor:pointer;list-style:none}
.apx-plus summary::-webkit-details-marker{display:none}
.apx-plus summary::after{content:' ▾';font-size:11px}
.apx-plus[open] summary::after{content:' ▴'}
.apx-ligne{display:grid;grid-template-columns:78px minmax(0,1fr) auto;gap:8px;align-items:center;font-size:12px;padding:5px 0;border-top:1px solid #f1f5f9}
.apx-ligne span:first-child{color:var(--gris)}
.apx-ligne span:nth-child(2){overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#334155}
.apx-actions{display:flex;justify-content:flex-end;gap:6px;margin-top:12px}
/* Indicateurs : trois blocs (Flotte, Finances, À traiter) */
.parc-ind{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(0,1.05fr);gap:10px;margin-bottom:16px}
@media(max-width:1100px){.parc-ind{grid-template-columns:1fr 1fr}.ind-traiter{grid-column:1/-1}}
@media(max-width:700px){.parc-ind{grid-template-columns:1fr}}
.ind-bloc{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:11px 14px}
.ind-bloc h4{margin:0 0 8px;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.4px;display:flex;align-items:center;gap:6px}
.ind-bloc h4 span:not(.pill){font-weight:400;text-transform:none;letter-spacing:0}
.ind-vals{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.ind-vals>div{display:flex;flex-direction:column;min-width:0}
.ind-vals b{font-size:18px;font-weight:700;color:var(--bleu);white-space:nowrap}
.ind-vals b small{font-size:12px;color:var(--gris);font-weight:400}
.ind-vals span{font-size:11.5px;color:#475569}
.ind-vals em{font-style:normal;font-size:10.5px;color:var(--gris);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ind-jauge{display:block;height:4px;border-radius:3px;background:#e2e8f0;margin-top:4px;overflow:hidden}
.ind-jauge i{display:block;height:100%}
.ind-traiter ul{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:2px 14px}
.ind-traiter li{display:flex;align-items:center;gap:8px;padding:3px 0;font-size:12.5px;min-width:0}
.ind-traiter li b{margin-left:auto;font-weight:700;color:#1e293b}
.ind-lien{border:none;background:none;padding:0;font:inherit;color:#334155;text-decoration:none;cursor:pointer;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ind-lien:hover{color:var(--accent);text-decoration:underline}
.ind-ok{display:flex;align-items:center;gap:8px;font-size:12.5px;color:#166534}
.acc .acc-flotte{grid-template-columns:minmax(0,3fr) minmax(0,2fr);align-items:stretch}
.acc>.panneau{margin-bottom:14px}
/* À traiter : catégories en onglets compacts */
.acc-cats{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.acc-cat{display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border:1px solid var(--bord);border-radius:8px;background:#fff;color:#475569;font-size:12.5px;font-weight:600;cursor:pointer;font-family:inherit}
.acc-cat:hover{border-color:#9fbfe0;color:var(--accent)}
.acc-cat.actif{background:var(--fond);border-color:var(--accent);color:var(--bleu)}
.acc-vue[hidden]{display:none}
/* Flotte : ligne choisie et pastille d'état */
.acc .mini-table tr.acc-veh.actif td{background:#eef5fc}
.acc-pt{display:inline-block;width:8px;height:8px;border-radius:50%}
.acc-pt.ok{background:var(--ok)}.acc-pt.ko{background:#f59e0b}
/* Aperçu du véhicule */
.acc-apercu .ap[hidden]{display:none}
.ap-tete{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.ap-tete strong{display:block;font-size:16px;color:var(--bleu);letter-spacing:.3px}
.ap-tete span{font-size:12px;color:var(--gris)}
.ap-ch{display:flex;align-items:center;gap:6px;font-size:12px;color:#475569;margin:6px 0 10px}
.ap-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin-bottom:12px}
.ap-stats>div{background:var(--fond);border-radius:8px;padding:7px 8px;display:flex;flex-direction:column}
.ap-stats .v{font-size:14px;font-weight:700;color:var(--bleu)}
.ap-stats .l{font-size:10px;color:var(--gris);text-transform:uppercase;letter-spacing:.3px;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ap-stats .ok{color:var(--ok)}.ap-stats .wa{color:#b45309}.ap-stats .ko{color:var(--ko)}
.ap-docs-tete{font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.3px;margin-bottom:6px}
.ap-doc{display:flex;align-items:center;gap:10px;width:100%;text-align:left;background:none;border:none;border-top:1px solid var(--bord);padding:7px 2px;cursor:pointer;font-family:inherit}
.ap-doc:hover{background:#f8fafc}
.ap-doc img,.ap-ext{flex:none;width:34px;height:34px;border-radius:6px;object-fit:cover;border:1px solid var(--bord)}
.ap-ext{display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;color:#fff;background:#2563eb;border:none}
.ap-ext.pdf{background:#dc2626}
.ap-doc-t{flex:1;min-width:0;display:flex;flex-direction:column}
.ap-doc-t b{font-size:12.5px;font-weight:600;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ap-doc-t span{font-size:11px;color:var(--gris)}
.ap-actions{display:flex;justify-content:flex-end;gap:6px;margin-top:10px;padding-top:10px;border-top:1px solid var(--bord)}
/* Activité récente repliable */
.acc-activite summary{list-style:none;cursor:pointer}
.acc-activite summary::-webkit-details-marker{display:none}
.acc-activite:not([open]) summary h3{margin-bottom:0}
.acc-chev{margin-left:auto;width:9px;height:9px;border-right:2px solid var(--gris);border-bottom:2px solid var(--gris);transform:rotate(45deg);transition:transform .15s}
.acc-activite[open] .acc-chev{transform:rotate(-135deg)}
@media(max-width:900px){.acc .grille,.acc .acc-bas{grid-template-columns:1fr}}
.acc .panneau h3{font-size:14px;color:var(--bleu);margin:0 0 10px;display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.acc .panneau h3 svg{flex:none}
.acc .panneau h3 .detail{margin-left:auto}
.acc .mini-table{width:100%;border-collapse:collapse;font-size:12.5px}
.acc .mini-table th{text-align:left;padding:7px 10px;background:var(--fond);color:var(--gris);font-weight:600;font-size:10.5px;text-transform:uppercase;letter-spacing:.3px}
.acc .mini-table td{padding:7px 10px;border-bottom:1px solid var(--bord);vertical-align:middle}
.acc .mini-table tr.clic{cursor:pointer}
.acc .mini-table tr.clic:hover td{background:#f8fafc}
.acc .nw{white-space:nowrap}.acc .dr,.acc .mini-table th.dr{text-align:right}.acc .fort{font-weight:600;color:#1e293b}.acc .att{color:var(--gris);font-size:11.5px}
.acc .etats{display:flex;gap:4px;flex-wrap:wrap}
.acc .ok{color:var(--ok)}.acc .wa{color:#b45309}.acc .ko{color:var(--ko)}
.acc .lien{color:var(--accent);font-weight:600;text-decoration:none;font-size:12px}
.acc .lien:hover{text-decoration:underline}
.acc-veille{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.acc-veille div{display:flex;flex-direction:column}
.acc-veille .v{font-size:18px;font-weight:700;color:var(--bleu)}
.acc-veille .l{font-size:10.5px;color:var(--gris);text-transform:uppercase;letter-spacing:.3px;margin-top:2px}
.acc-rapides{display:flex;flex-wrap:wrap;gap:6px}
.acc-ok{display:flex;align-items:center;gap:10px;color:#166534;font-size:13px;margin-bottom:14px}
.acc-ok svg{color:var(--ok)}
.acc-eng{display:flex;flex-direction:column;gap:4px;margin-top:10px;font-size:12.5px}
.acc-eng a{color:#334155;text-decoration:none}
.acc-eng a:hover{color:var(--accent)}
.tab-panel.actif{display:block}
.panel-head{display:flex;justify-content:space-between;align-items:center;padding:14px 0 10px}
.panel-head h3{font-size:15px;font-weight:700;color:var(--bleu);margin:0;display:flex;align-items:center;gap:8px}
.panneau{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:16px}
table{width:100%;border-collapse:collapse;font-size:12.5px}
thead th{background:#f8fafc;border-bottom:2px solid var(--bord);padding:8px 10px;text-align:left;font-size:11px;text-transform:uppercase;color:var(--gris);font-weight:700}
tbody td{padding:8px 10px;border-bottom:1px solid #f1f5f9;vertical-align:middle}
tbody tr:hover{background:#f8fafc}
.btn{background:var(--accent);color:#fff;border:none;padding:8px 16px;border-radius:8px;font-size:13px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn.sec{background:#fff;color:var(--accent);border:1px solid var(--accent)}
.btn.sm{padding:5px 12px;font-size:11.5px}
.btn.ko{background:var(--ko)}
.btn svg{width:14px;height:14px}
.pill{padding:2px 9px;border-radius:10px;font-size:10.5px;font-weight:600;white-space:nowrap}
.p-ok{background:#dcfce7;color:var(--ok)}
.p-warn{background:#fef3c7;color:#b45309}
.p-ko{background:#fee2e2;color:var(--ko)}
.p-cours{background:#dbeafe;color:var(--accent)}
.p-gris{background:#e2e8f0;color:#475569}
.cat-pill{padding:2px 8px;border-radius:6px;font-size:10px;font-weight:700;text-transform:uppercase}
.cat-taxi{background:#dbeafe;color:#1d4ed8}
.cat-vtc{background:#f3e8ff;color:#7c3aed}
.alerte{display:flex;gap:10px;align-items:center;border-radius:10px;padding:10px 14px;font-size:12.5px;margin-bottom:12px}
.alerte.ok{background:#f0fdf4;border:1px solid #bbf7d0;color:var(--ok)}
dialog{border:none;border-radius:14px;padding:24px;width:560px;max-width:95vw;box-shadow:0 8px 30px rgba(0,0,0,.18);max-height:85vh;overflow-y:auto}
dialog::backdrop{background:rgba(22,56,92,.35)}
dialog h3{margin:0 0 16px;font-size:16px;color:var(--bleu);display:flex;align-items:center;gap:8px}
dialog h3 svg{width:18px;height:18px;color:var(--accent)}
.dlg-section{font-size:11px;font-weight:700;text-transform:uppercase;color:var(--accent);margin:16px 0 6px;padding-bottom:4px;border-bottom:1px solid #e8f0fe;letter-spacing:.5px}
/* Résumé de l'opération en tête des fiches Statuer / Réaliser */
.op-resume{background:#f8fafc;border:1px solid var(--bord);border-radius:8px;padding:9px 14px;font-size:12.5px;line-height:1.55}
.op-resume-sec{color:var(--gris)}
/* Saisie d'une ligne de facture, au-dessus du tableau */
.fac-ajout{display:flex;gap:6px;align-items:center;margin-bottom:8px}
.fac-ajout input{padding:6px 8px;border:1px solid var(--bord);border-radius:6px;font-size:12.5px;min-width:0}
dialog label{font-size:12px;color:var(--gris);display:block;margin:8px 0 3px;font-weight:600}
dialog input,dialog select,dialog textarea{width:100%;padding:8px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px}
dialog textarea{resize:vertical;min-height:50px}
dialog input:focus,dialog select:focus,dialog textarea:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(46,116,181,.12)}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.form-row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
.req{color:var(--ko)}
.filtre-bar{display:flex;gap:8px;margin-bottom:10px;flex-wrap:wrap;align-items:center}
/* Saisie de recette : chauffeurs en cartes, suite du formulaire après le choix */
.sr-tete{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px}
.sr-tete h4{margin:0;font-size:14px;color:var(--bleu);display:flex;align-items:center;gap:6px}
.sr-autre{padding:5px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12px;background:#fff;color:#475569}
.sr-cartes{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px}
.sr-carte{display:flex;align-items:center;gap:10px;text-align:left;background:#fff;border:1px solid var(--bord);border-radius:10px;padding:8px 10px;cursor:pointer;font-family:inherit;transition:border-color .15s,background .15s}
.sr-carte .ini{flex:none;width:32px;height:32px;border-radius:50%;background:#e0ecf8;color:var(--bleu);font-size:11.5px;font-weight:700;display:flex;align-items:center;justify-content:center}
.sr-carte.repos .ini{background:#fef3c7;color:#b45309}
.sr-carte .t{display:flex;flex-direction:column;min-width:0}
.sr-carte b{font-size:13px;font-weight:600;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sr-carte .t span{font-size:11.5px;color:var(--gris)}
.sr-carte:hover,.sr-carte.actif{border-color:var(--accent);background:#f5f9fd}
/* Fenêtre de saisie : un montant, sa jauge, l'essentiel ; le reste à la demande */
/* En-tête et pied toujours visibles ; seul le corps défile quand l'écran est court (portable, déficit à justifier) */
/* Ancrée en haut : elle s'allonge vers le bas sans se recentrer pendant la saisie */
dialog.dlg-sr{width:440px;padding:0;overflow:hidden;margin-top:min(7vh,56px);max-height:calc(100dvh - min(7vh,56px) - 12px)}
dialog.dlg-sr form{display:flex;flex-direction:column;max-height:calc(100dvh - min(7vh,56px) - 12px)}
#dlg-recette{margin-top:min(7vh,56px);max-height:calc(100dvh - min(7vh,56px) - 12px)}
.rec-err{margin:0 0 10px;padding:8px 12px;border-radius:8px;background:#fef2f2;color:#b91c1c;font-size:12.5px}
.rec-err[hidden]{display:none}
.rec-suite{font-size:12px;color:#475569;margin-top:6px}
.dlg-sr .sr-entete{flex:none;display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:16px 20px 12px;border-bottom:1px solid var(--bord)}
.dlg-sr .sr-entete strong{display:block;font-size:15px;color:var(--bleu)}
.dlg-sr .sr-entete span{font-size:12px;color:var(--gris)}
.dlg-sr .sr-fermer{border:none;background:none;font-size:22px;line-height:1;color:#94a3b8;cursor:pointer;padding:0 2px}
.dlg-sr .sr-fermer:hover{color:var(--ko)}
.dlg-sr .sr-corps{padding:14px 20px 4px;overflow-y:auto;min-height:0;flex:1 1 auto}
.dlg-sr label{margin:10px 0 4px}
.dlg-sr .sr-montant{display:flex;align-items:center;border:1px solid var(--bord);border-radius:10px;padding:0 14px;background:#fff}
.dlg-sr .sr-montant:focus-within{border-color:var(--accent);box-shadow:0 0 0 3px rgba(46,116,181,.12)}
#form-saisie-recette .sr-montant input[type="number"]{border:none;box-shadow:none;padding:10px 0;font-size:24px;font-weight:700;color:var(--bleu);background:none}
.dlg-sr .sr-montant span{font-size:15px;font-weight:600;color:var(--gris);white-space:nowrap}
.dlg-sr .sr-montant input{flex:1;min-width:0}
/* Montant mis en forme (« 5 000 F ») : sur une ligne, il remplace le « F » fixe */
.dlg-sr .sr-montant .f-aide{font-size:13px;margin:0}
.dlg-sr .sr-montant .f-aide:not(:empty) + span{display:none}
.dlg-sr .sr-ecart{margin-top:8px}
.sr-jauge{height:6px;border-radius:4px;background:#e2e8f0;overflow:hidden}
.sr-jauge i{display:block;height:100%;border-radius:4px;transition:width .2s}
.sr-jauge-txt{font-size:12px;margin-top:5px;color:#475569}
.dlg-sr .sr-ligne{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.dlg-sr .sr-motif{margin-top:12px;padding-top:2px;border-top:1px dashed var(--bord)}
.dlg-sr .sr-motif textarea{margin-top:6px}
.dlg-sr .sr-valid{display:flex;align-items:center;gap:6px;margin-top:8px;font-size:12px;color:var(--gris)}
.dlg-sr .sr-valid span{margin-right:4px}
.dlg-sr .sr-valid label{display:inline-flex;align-items:center;gap:5px;margin:0;padding:4px 10px;border:1px solid var(--bord);border-radius:8px;font-weight:600;color:#334155;cursor:pointer}
.dlg-sr .sr-valid input{width:auto;margin:0;accent-color:var(--accent)}
.dlg-sr .sr-plus{margin-top:12px}
.dlg-sr .sr-plus summary{font-size:12px;font-weight:600;color:var(--accent);cursor:pointer;list-style:none}
.dlg-sr .sr-plus summary::before{content:'+ '}
.dlg-sr .sr-plus[open] summary::before{content:'− '}
.dlg-sr .sr-plus textarea{margin-top:8px}
.act-btn.lieu-act{color:#94a3b8}
.act-btn.lieu-act.ok{color:var(--ok)}
.dlg-sr .sr-pied{flex:none;display:flex;align-items:center;justify-content:flex-end;gap:8px;padding:12px 20px 16px;margin-top:10px;border-top:1px solid var(--bord)}
.dlg-sr .sr-pied span{margin-right:auto;font-size:11.5px;color:var(--gris)}
/* Listes : un panneau par liste (titre, notes, totaux, filtres, tableau), comme l'accueil et le tableau de bord */
.panneau.liste{margin-bottom:14px}
.panneau.liste>.panel-head{padding:0 0 12px}
.panneau.liste>.panel-head h3{font-size:14px}
.panneau.liste .filtre-bar{padding:10px 0 0;border-top:1px solid var(--bord);margin-bottom:10px}
.note-parc{font-size:12.5px;color:#475569;background:var(--fond);border-radius:8px;padding:8px 12px;margin-bottom:10px}
.totaux-parc{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}
.totaux-parc>span{display:flex;flex-direction:column;font-size:10.5px;color:var(--gris);text-transform:uppercase;letter-spacing:.3px;background:var(--fond);border-radius:8px;padding:7px 12px}
.totaux-parc>span strong{font-size:15px;text-transform:none;letter-spacing:0;margin-top:2px}
.m-ind .m-ind-b{display:flex;flex-direction:column;align-items:flex-start;font:inherit;font-size:10.5px;color:var(--gris);text-transform:uppercase;letter-spacing:.3px;background:var(--fond);border:1px solid transparent;border-radius:8px;padding:7px 12px;cursor:pointer;text-align:left}
.m-ind .m-ind-b strong{display:flex;align-items:center;gap:6px;font-size:15px;color:#1e293b;text-transform:none;letter-spacing:0;margin-top:2px}
.m-ind .m-ind-b:hover:not(:disabled),.m-ind .m-ind-b.actif{border-color:var(--accent);background:#fff}
.m-ind .m-ind-b:disabled{cursor:default;opacity:.7}
.m-ind .pr-pt{display:inline-block;width:7px;height:7px;border-radius:50%}
.m-ind .pr-ko{background:var(--ko)}.m-ind .pr-warn{background:#f59e0b}
.m-planifier{display:flex;flex-wrap:wrap;gap:4px 18px;margin:-2px 0 12px;padding:8px 12px;border:1px dashed var(--bord);border-radius:8px;font-size:12px;color:#334155}
.m-planifier[hidden]{display:none}
.m-planifier em{font-style:normal;color:var(--gris);margin-left:6px}
.m-planifier .lien-b{border:none;background:none;color:var(--accent);font:inherit;font-weight:600;cursor:pointer;margin-left:6px;padding:0}
.m-planifier .lien-b:hover{text-decoration:underline}
.reports-parc{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;padding:8px 12px;background:#fffbeb;border-radius:8px;font-size:12.5px;color:#92400e}
.reports-parc a{margin-left:auto;font-weight:600;color:#92400e;text-decoration:none}
.reports-parc a:hover{text-decoration:underline}
/* Pannes : véhicule, ancienneté, urgence et avancement lisibles d'un coup d'œil */
#tbl-pannes .dr{text-align:right}#tbl-pannes .nw{white-space:nowrap}
.pn-veh strong{display:block}.pn-veh span{font-size:11px;color:var(--gris)}
.pn-date{white-space:nowrap}.pn-date span{display:block;font-size:11px;color:var(--gris)}.pn-date span.ko{color:var(--ko);font-weight:600}
.pn-desc{max-width:280px}.pn-desc span{display:block;color:#1e293b}.pn-desc em{display:block;font-style:normal;font-size:11.5px;color:var(--gris);margin-top:1px}
.pn-urg{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;white-space:nowrap}
.pn-urg i{width:8px;height:8px;border-radius:50%;background:#94a3b8}
.pn-urg.u-critique{color:var(--ko)}.pn-urg.u-critique i{background:var(--ko);box-shadow:0 0 0 3px #fee2e2}
.pn-urg.u-haute{color:#c2410c}.pn-urg.u-haute i{background:#ea580c}
.pn-urg.u-moyenne{color:#b45309}.pn-urg.u-moyenne i{background:#f59e0b}
.pn-urg.u-faible{color:#475569}
.pn-etapes{display:flex;gap:3px;width:96px}
.pn-etapes i{flex:1;height:5px;border-radius:3px;background:#e2e8f0}
.pn-etapes i.fait{background:var(--accent)}
.pn-etapes i.fait.clos,.pn-etapes:has(i.clos) i.fait{background:var(--ok)}
.pn-etape-lib{display:block;font-size:11px;color:var(--accent);font-weight:600;margin-top:3px}
.pn-etape-lib.clos{color:var(--ok)}
.pn-emp{display:block;width:max-content;margin:3px 0 0 auto;font-size:9.5px}
.maint-alerte{--pt:var(--gris);display:flex;align-items:center;gap:10px;justify-content:space-between;padding:6px 6px 6px 26px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;background:#fff radial-gradient(circle,var(--pt) 3.5px,transparent 4px) no-repeat 9px center}
.maint-alerte em{color:var(--gris);font-style:normal}
.maint-alerte.ko{--pt:var(--ko)}.maint-alerte.warn{--pt:#f59e0b}
.filtre-resultat{margin-left:auto;font-size:12px;color:var(--mute);white-space:nowrap}
.filtre-bar select,.filtre-bar input[type="month"],.filtre-bar input[type="text"],.filtre-bar input[type="search"]{padding:5px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12px}
#form-saisie-recette select,#form-saisie-recette input[type="number"],#form-saisie-recette input[type="date"],#form-saisie-recette textarea{width:100%;padding:8px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px;background:#fff;color:#1e293b;transition:border-color .15s,box-shadow .15s;-webkit-appearance:none;appearance:none}
#form-saisie-recette select{background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%231F4E79' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 10px center;padding-right:30px}
#form-saisie-recette select:focus,#form-saisie-recette input[type="number"]:focus,#form-saisie-recette textarea:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(46,116,181,.12)}
#form-saisie-recette select:hover,#form-saisie-recette input[type="number"]:hover{border-color:var(--accent)}
.urgence-faible{color:#475569}.urgence-moyenne{color:var(--warn)}.urgence-haute{color:#ea580c;font-weight:700}.urgence-critique{color:var(--ko);font-weight:700}
.detail-row td{padding:0!important;border-bottom:1px solid #f1f5f9}
.detail-content{background:#f8fafc;padding:8px 16px;font-size:12px;color:#334155;line-height:1.6}
.detail-content strong{color:var(--bleu);font-size:11px;text-transform:uppercase;letter-spacing:.3px}
.act-btn.info{color:var(--accent)}
.act-btn.info:hover{background:rgba(46,116,181,.08)}
.act-row{display:flex;gap:4px;align-items:center}
.act-btn{background:none;border:none;cursor:pointer;padding:3px;border-radius:4px;color:var(--gris)}
.act-btn:hover{background:#f1f5f9;color:var(--bleu)}
.act-btn.del{color:var(--ko)}
.act-btn.del:hover{background:#fef2f2}
.edit-icon-btn{width:32px;height:32px;border-radius:50%;background:rgba(46,116,181,.1);color:var(--accent);display:inline-flex;align-items:center;justify-content:center;transition:all .2s ease;border:none;cursor:pointer;padding:0}
.edit-icon-btn:hover{background:var(--accent);color:#fff;transform:scale(1.1);box-shadow:0 2px 8px rgba(31,78,121,.25)}
.header-actions{display:flex;gap:8px;align-items:center}
.empty-msg{text-align:center;color:var(--gris);padding:24px;font-size:12.5px}
.dg-mode .act-row,.dg-mode .gc-detail,.dg-mode .gc-chevron,.dg-mode #form-grille-ind{display:none!important}
@media(max-width:900px){.kpis{grid-template-columns:repeat(2,1fr)}.form-row,.form-row3{grid-template-columns:1fr}table{display:block;overflow-x:auto}thead{display:table-header-group}tbody{display:table-row-group}.panel-head{flex-wrap:wrap;gap:8px}.header-actions{flex-wrap:wrap}.filtre-bar{flex-direction:column;align-items:stretch;flex-wrap:nowrap}}
@media(max-width:600px){.kpis{grid-template-columns:1fr}.kpi .val{font-size:22px}.tab-btn{padding:8px 12px;font-size:12px}.tab-btn svg{width:14px;height:14px}.panneau{padding:10px 8px}.panel-head h3{font-size:13px}.btn.sm{padding:4px 8px;font-size:10.5px}dialog{padding:16px;width:95vw}.act-row{gap:2px}.type-item{flex-wrap:wrap;gap:6px}.type-item .code{display:none}}
@media(max-width:400px){.tab-btn span.pill{display:none}.tab-btn{padding:6px 8px;gap:4px}.kpi{padding:10px}.gc-row{padding:10px 12px;gap:8px}.gc-montant{font-size:13px;min-width:60px}}
.scroll-wrap{position:relative}
.scroll-wrap .scroll-arrow{position:absolute;top:50%;transform:translateY(-50%);width:28px;height:28px;border-radius:50%;background:var(--accent);color:#fff;border:none;cursor:pointer;display:none;align-items:center;justify-content:center;z-index:2;box-shadow:0 2px 6px rgba(0,0,0,.15);opacity:.85;transition:opacity .15s}
.scroll-wrap .scroll-arrow:hover{opacity:1}
.scroll-wrap .scroll-arrow.left{left:2px}
.scroll-wrap .scroll-arrow.right{right:2px}
.scroll-wrap .scroll-arrow svg{width:14px;height:14px}
/* Grille chauffeurs recettes */
.gc-list{display:flex;flex-direction:column;gap:6px}
.gc-item{background:var(--carte);border:1px solid var(--bord);border-radius:10px;overflow:hidden;transition:box-shadow .15s}
.gc-item:hover{box-shadow:0 2px 8px rgba(0,0,0,.06)}
.gc-item.gc-repos{border-color:#bbf7d0;background:#f7fdf9}
.gc-item.gc-inactif{opacity:.65}
.gc-av-off{background:var(--gris)!important;color:#fff!important}
.gc-item.gc-fait{border-color:#bfd7ee}
.gc-item.gc-bloque{border-color:#fecaca;background:#fffafa;opacity:.7}
.gc-row{display:flex;align-items:center;gap:12px;padding:12px 16px;cursor:pointer;user-select:none}
.gc-row:hover{background:rgba(46,116,181,.04)}
.gc-avatar{width:36px;height:36px;border-radius:50%;background:var(--fond);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--bleu)}
.gc-info{flex:1;min-width:0}
.gc-nom{font-size:13.5px;font-weight:700;color:var(--bleu);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gc-sub{font-size:11.5px;color:var(--gris);display:flex;align-items:center;gap:6px;margin-top:2px}
.gc-montant{font-size:15px;font-weight:700;color:var(--bleu);text-align:right;min-width:80px}
.gc-montant.gc-ok{color:var(--ok)}
.gc-montant.gc-ko{color:var(--ko)}
.gc-chevron{width:20px;height:20px;color:var(--gris);transition:transform .2s;flex-shrink:0}
.gc-item.gc-open .gc-chevron{transform:rotate(180deg)}
.gc-detail{max-height:0;overflow:hidden;transition:max-height .25s ease-out}
.gc-item.gc-open .gc-detail{max-height:600px}
.gc-form{padding:0 16px 14px;display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:10px;align-items:end}
.gc-form label{font-size:10.5px;color:var(--gris);font-weight:600;text-transform:uppercase;letter-spacing:.3px}
.gc-form input,.gc-form select{padding:7px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px;width:100%}
.gc-form input[type=number]{text-align:right}
.gc-form .gc-btn-val{padding:7px 16px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;border:none;display:flex;align-items:center;gap:4px;white-space:nowrap}
.gc-form .gc-btn-val.nouveau{background:var(--accent);color:#fff}
.gc-form .gc-btn-val.maj{background:var(--ok);color:#fff}
@media(max-width:700px){.gc-form{grid-template-columns:1fr 1fr;gap:8px}.gc-montant{min-width:60px;font-size:13px}}
/* Documents du parc */
.act-docs{position:relative;display:inline-flex;align-items:center;gap:1px}
.act-docs .docs-n{font-size:10px;font-weight:700;line-height:1}
.act-docs.a-docs{color:var(--accent)}
.act-docs.v-semaine{color:#b45309}.act-docs.v-proche{color:#c2410c}.act-docs.v-retard{color:var(--ko)}
.act-docs.v-semaine::after,.act-docs.v-proche::after,.act-docs.v-retard::after{content:"";position:absolute;top:0;left:0;width:6px;height:6px;border-radius:50%;background:currentColor;box-shadow:0 0 0 2px #fff}
.dg-mode .act-row:has(.act-docs){display:flex!important}
.dg-mode .act-row>:not(.act-docs){display:none!important}
#dlg-docs{width:94vw;max-width:780px;border:none;border-radius:16px;padding:0;box-shadow:0 18px 50px rgba(15,23,42,.22)}
#dlg-docs::backdrop,#dlg-apercu::backdrop{background:rgba(15,23,42,.45)}
#dlg-docs .dlg-fermer,#dlg-apercu .dlg-fermer{position:absolute;top:12px;right:12px;width:30px;height:30px;border-radius:50%;border:none;background:#f1f5f9;color:#475569;cursor:pointer;display:flex;align-items:center;justify-content:center;z-index:2}
#dlg-docs .dlg-fermer:hover,#dlg-apercu .dlg-fermer:hover{background:#e2e8f0;color:#0f172a}
#docs-contenu{padding:22px 24px 24px;max-height:86vh;overflow:auto}
.apercu-absent{display:flex;flex-direction:column;gap:6px;align-items:center;justify-content:center;text-align:center;padding:60px 24px;color:#d1d5db;font-size:13px;max-width:420px;margin:auto}
.apercu-absent strong{color:#fff;font-size:15px;font-weight:600}
.docs-chargement{padding:40px;text-align:center;color:var(--gris);font-size:13px}
.docs-tete{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;padding-right:36px;margin-bottom:14px}
.docs-sur{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--gris);font-weight:600}
.docs-tete h3{margin:2px 0 0;font-size:17px;color:var(--bleu);font-weight:700}
.docs-stats{display:flex;gap:8px;align-items:center;font-size:12px;color:var(--gris);white-space:nowrap}
.docs-stats strong{color:#0f172a}
.docs-alerte{background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;border-radius:999px;padding:2px 9px;font-weight:600}
.docs-depot{border:1px solid var(--bord);border-radius:12px;padding:12px;background:#f8fafc;margin-bottom:16px}
.docs-renouv{display:flex;align-items:center;gap:8px;font-size:12.5px;color:#1e40af;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:7px 10px;margin-bottom:10px}
.docs-renouv[hidden]{display:none}
.docs-renouv svg{width:15px;height:15px;flex:none}
.docs-lien{margin-left:auto;background:none;border:none;color:var(--accent);font-weight:600;cursor:pointer;font-size:12px}
.docs-zone{position:relative;display:flex;flex-direction:column;align-items:center;gap:3px;border:1.5px dashed #cbd5e1;border-radius:10px;padding:14px;background:#fff;cursor:pointer;text-align:center;transition:border-color .15s,background .15s}
.docs-zone:hover,.docs-zone.survol{border-color:var(--accent);background:#f5f9ff}
.docs-zone:focus-within{outline:2px solid var(--accent);outline-offset:1px}
.docs-zone input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer}
.docs-zone svg{width:22px;height:22px;color:var(--accent)}
.docs-zone-txt{font-size:13px;color:#334155}.docs-zone-txt strong{color:var(--accent)}
.docs-zone-aide{font-size:11px;color:var(--gris)}
.docs-zone.choisi{border-style:solid;border-color:#93c5fd;background:#f5f9ff}
.docs-choisis{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px;margin-top:10px}
.docs-choisis[hidden]{display:none}
.docs-fichier{display:flex;gap:8px;align-items:flex-start;background:#fff;border:1px solid var(--bord);border-radius:9px;padding:7px}
.docs-fichier .vig{flex:none;width:46px;height:46px;border-radius:6px;background:#f1f5f9 center/cover no-repeat;display:flex;align-items:center;justify-content:center;font-size:9.5px;font-weight:700;color:#475569}
.docs-fichier .corps{flex:1;min-width:0}
.docs-fichier .nom{font-size:11px;color:var(--gris);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.docs-fichier input{width:100%;box-sizing:border-box;margin-top:3px;padding:5px 7px;border:1px solid var(--bord);border-radius:6px;font-size:12px;font-family:inherit}
.docs-fichier input:focus-visible{outline:2px solid var(--accent);outline-offset:1px}
.docs-fichier .retirer{flex:none;border:0;background:none;color:#94a3b8;cursor:pointer;font-size:14px;line-height:1;padding:2px}
.docs-fichier .retirer:hover{color:var(--ko)}
.doc-vignette{flex:none;width:52px;height:52px;border-radius:8px;overflow:hidden;border:1px solid var(--bord);padding:0;background:#f8fafc;cursor:zoom-in}
.doc-vignette img{width:100%;height:100%;object-fit:cover;display:block}
.docs-champs{display:grid;grid-template-columns:repeat(3,1fr);gap:8px 10px;margin-top:10px}
.docs-champs label{display:flex;flex-direction:column;gap:3px;font-size:11.5px;color:#475569;font-weight:600}
.docs-champs label[hidden]{display:none}
.docs-champs input,.docs-champs select{padding:7px 9px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;font-weight:400;font-family:inherit;background:#fff;color:#0f172a}
.docs-champs input:focus-visible,.docs-champs select:focus-visible{outline:2px solid var(--accent);outline-offset:1px}
.docs-champs .docs-notes{grid-column:span 2}
.docs-champs .docs-exp input{border-color:#fdba74}
.docs-actions{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin-top:10px}
.docs-msg{font-size:12px;color:var(--gris);margin-right:auto}.docs-msg.ko{color:var(--ko)}.docs-msg.ok{color:var(--ok)}
.docs-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border:none;border-radius:9px;background:var(--accent);color:#fff;font-size:12.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(46,116,181,.3)}
.docs-btn:hover{background:#245f96}.docs-btn:disabled{opacity:.6;cursor:wait}
.docs-btn svg{width:15px;height:15px}
.docs-liste{display:flex;flex-direction:column;gap:6px}
/* Sélection de plusieurs documents (retrait groupé) */
.docs-outils{display:flex;align-items:center;justify-content:flex-end;min-height:30px;margin-bottom:6px}
.docs-outils .docs-lien{margin-left:0}
.docs-selbar{display:flex;align-items:center;gap:12px;width:100%}
.docs-selbar[hidden]{display:none}
.docs-sel-n{margin-right:auto;font-size:12.5px;color:#334155;font-weight:600}
.docs-selbar{gap:6px}
.docs-ic{position:relative;display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border:1px solid var(--bord);border-radius:8px;background:#fff;color:#475569;cursor:pointer}
.docs-ic:hover{border-color:#bfdbfe;color:var(--accent);background:#f5f9ff}
.docs-ic.danger{color:var(--ko);border-color:#fecaca}
.docs-ic.danger:hover{background:#fef2f2;color:#b91c1c}
.docs-ic:disabled{opacity:.4;cursor:default;background:#fff}
.docs-ic[hidden]{display:none}
.docs-ic .n{position:absolute;top:-6px;right:-7px;min-width:17px;height:17px;padding:0 4px;border-radius:999px;background:var(--ko);color:#fff;font-size:10.5px;font-weight:700;line-height:17px;text-align:center}
/* Retour visible après une action dans le dossier (retrait, dépôt…) */
.docs-retour{display:flex;align-items:center;gap:8px;margin:0 0 12px;padding:8px 12px;border-radius:8px;font-size:12.5px;font-weight:600}
.docs-retour.ok{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
.docs-retour.ko{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
.docs.sel-mode .doc[data-retirable]{cursor:pointer}
.docs.sel-mode .doc[data-retirable].coche{border-color:var(--accent);background:#f5f9ff}
.docs.sel-mode .doc:not([data-retirable]){opacity:.5}
.doc-coche{flex:none;width:16px;height:16px;margin:4px 0 0;accent-color:var(--accent);cursor:pointer}
.docs-vide{padding:18px;text-align:center;font-size:12.5px;color:var(--gris);border:1px dashed var(--bord);border-radius:10px}
.docs-section{margin:18px 0 8px;font-size:12px;font-weight:700;color:#334155;display:flex;align-items:center;gap:6px}
.docs-section span,.docs-histo summary span{background:#f1f5f9;color:#475569;border-radius:999px;padding:1px 8px;font-size:11px;font-weight:600}
.doc{display:flex;align-items:flex-start;gap:12px;padding:10px 12px;border:1px solid var(--bord);border-radius:10px;background:#fff;transition:border-color .15s,box-shadow .15s}
.doc:hover{border-color:#bfdbfe;box-shadow:0 2px 8px rgba(30,64,175,.06)}
.doc.ancien{background:#f8fafc;opacity:.75}
.doc-ic{flex:none;width:38px;height:44px;border-radius:7px;display:flex;align-items:flex-end;justify-content:center;padding-bottom:6px;font-size:9.5px;font-weight:700;letter-spacing:.03em;color:#fff;position:relative}
.doc-ic::before{content:"";position:absolute;top:0;right:0;width:10px;height:10px;background:rgba(255,255,255,.35);border-bottom-left-radius:4px}
.doc-ic.pdf{background:#dc2626}.doc-ic.img{background:#0891b2}.doc-ic.xls{background:#16a34a}.doc-ic.doc{background:#2563eb}
.doc-corps{flex:1;min-width:0}
.doc-titre{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
.doc-nom{background:none;border:none;padding:0;font:inherit;font-size:13.5px;font-weight:600;color:#0f172a;cursor:pointer;text-decoration:none;text-align:left}
.doc-nom:hover{color:var(--accent);text-decoration:underline}
.doc-cat{font-size:10.5px;font-weight:600;color:#475569;background:#f1f5f9;border-radius:5px;padding:1px 6px}
.doc-validite{display:inline-flex;align-items:center;gap:4px;font-size:10.5px;font-weight:700;border-radius:999px;padding:1px 8px}
.doc-validite i{width:6px;height:6px;border-radius:50%;background:currentColor}
.doc-validite.v-ok{color:#15803d;background:#f0fdf4}
.doc-validite.v-semaine{color:#b45309;background:#fffbeb}
.doc-validite.v-proche{color:#c2410c;background:#fff7ed}
.doc-validite.v-retard{color:#b91c1c;background:#fef2f2}
.doc-meta{display:flex;flex-wrap:wrap;gap:2px 0;margin-top:3px;font-size:11.5px;color:var(--gris)}
.doc-meta span:not(:last-child)::after{content:"·";margin:0 6px;color:#cbd5e1}
.doc-objet{color:#1e40af;font-weight:600}
.doc-notes{margin-top:4px;font-size:12px;color:#475569}
.doc-act{display:flex;gap:2px;flex:none}
.doc-b{width:30px;height:30px;border-radius:8px;border:none;background:none;color:#64748b;display:flex;align-items:center;justify-content:center;cursor:pointer}
.doc-b svg{width:15px;height:15px}
.doc-b:hover{background:#eff6ff;color:var(--accent)}
.doc-b.del:hover{background:#fef2f2;color:var(--ko)}
.doc-ic.manq{background:#fef2f2;color:var(--ko);font-size:15px}
.doc-manque{font-size:11px;font-weight:600;color:var(--ko);background:#fef2f2;border-radius:999px;padding:1px 8px;white-space:nowrap}
.doc.manquant .doc-nom{color:#475569;cursor:default}
.doc-rejoindre{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border:1px solid var(--accent);border-radius:8px;color:var(--accent);font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap;background:#fff}
.doc-rejoindre:hover{background:#eff6ff}
.doc-rejoindre svg{width:14px;height:14px}
.doc-rejoindre.envoi{opacity:.6;pointer-events:none}
.docs-manquants{margin:0 0 14px;font-size:12.5px;color:#991b1b;background:#fef2f2;border-radius:8px;padding:8px 12px;line-height:1.45}
.docs-histo{margin-top:16px}
.docs-histo summary{cursor:pointer;font-size:12px;font-weight:700;color:#475569;display:flex;align-items:center;gap:6px;margin-bottom:8px}
#dlg-apercu{width:96vw;max-width:1100px;height:92vh;border:none;border-radius:14px;padding:0;overflow:hidden;box-shadow:0 18px 50px rgba(15,23,42,.3)}
#dlg-apercu[open]{display:flex;flex-direction:column}
.apercu-tete{display:flex;align-items:center;gap:10px;padding:12px 56px 12px 18px;border-bottom:1px solid var(--bord)}
.apercu-tete strong{font-size:14px;color:#0f172a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.apercu-tete a{margin-left:auto;font-size:12px;font-weight:600;color:var(--accent);text-decoration:none;display:inline-flex;align-items:center;gap:5px;white-space:nowrap}
.apercu-tete a:hover{text-decoration:underline}
.apercu-corps{flex:1;background:#525659;display:flex;align-items:center;justify-content:center;overflow:auto}
.apercu-corps{position:relative}
.apercu-corps.charge::after{content:"";position:absolute;top:50%;left:50%;width:34px;height:34px;margin:-17px 0 0 -17px;border:3px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:apx-tourne .8s linear infinite}
@keyframes apx-tourne{to{transform:rotate(360deg)}}
.apercu-corps iframe{width:100%;height:100%;border:none;background:#fff}
.apercu-corps img{max-width:100%;max-height:100%;object-fit:contain;background:#fff}
.docs-bandeau{border:1px solid #fed7aa;background:#fffbf5;border-radius:12px;padding:10px 14px;margin:0 0 12px}
.docs-bandeau summary{display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;color:#9a3412;list-style:none}
.docs-bandeau summary::-webkit-details-marker{display:none}
.docs-bandeau summary svg{width:16px;height:16px;flex:none}
.docs-bandeau summary .chev{margin-left:auto;transition:transform .15s}
.docs-bandeau[open] summary .chev{transform:rotate(180deg)}
.docs-bandeau ul{list-style:none;margin:10px 0 2px;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:6px}
.docs-bandeau li{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #fde3c8;border-radius:9px;padding:7px 10px;font-size:12.5px;cursor:pointer}
.docs-bandeau li:hover{border-color:#fdba74}
.docs-bandeau li .q{margin-left:auto;font-size:11px;font-weight:700;white-space:nowrap}
.docs-bandeau li .q.v-retard{color:#b91c1c}.docs-bandeau li .q.v-proche{color:#c2410c}.docs-bandeau li .q.v-semaine{color:#b45309}
.docs-bandeau li .o{color:var(--gris);font-size:11.5px}
@media(max-width:700px){.docs-champs{grid-template-columns:1fr 1fr}.docs-champs .docs-notes{grid-column:span 2}.docs-tete{flex-direction:column;align-items:flex-start}.doc{flex-wrap:wrap}.doc-act{width:100%;justify-content:flex-end}}
.parc-periode{display:flex;align-items:center;flex-wrap:wrap;gap:8px 12px;background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:10px 14px;margin:4px 0 12px}
.parc-periode .titre{display:flex;align-items:center;gap:8px;font-size:12.5px;color:#475569;flex-wrap:wrap}
.parc-periode .titre svg{width:16px;height:16px;color:#2e74b5;flex:none}
.parc-periode .titre strong{color:#1f4e79}
.parc-periode .titre .ex{color:var(--gris)}
.parc-periode form{display:flex;align-items:center;flex-wrap:wrap;gap:6px;margin:0 0 0 auto;font-size:12px;color:var(--gris)}
.parc-periode select,.parc-periode input{padding:6px 9px;border:1px solid var(--bord);border-radius:8px;background:#fff;color:#334155;font-size:12px;font-family:inherit}
.parc-periode input{width:134px}
.parc-periode select:focus-visible,.parc-periode input:focus-visible{outline:2px solid #2e74b5;outline-offset:1px}
.parc-periode button{padding:6px 12px;border-radius:8px;border:1px solid #2e74b5;background:#2e74b5;color:#fff;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit}
.parc-periode button:hover{background:#245f96}
.parc-periode .reinit{font-size:12px;color:#2e74b5;text-decoration:none;font-weight:600}
.parc-periode .reinit:hover{text-decoration:underline}
@media(max-width:800px){.parc-periode form{margin-left:0}}

.apx-statut{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:10px 0;padding:8px 12px;border-radius:10px;background:#f8fafc;font-size:12.5px}
.apx-statut p{margin:0;line-height:1.5}
.apx-statut strong{font-weight:600}
.apx-statut .motif{color:var(--mute)}
.apx-statut .ko{color:#b91c1c;font-weight:600}
.apx-statut .btn{flex:none;margin-left:auto}
.apx-statut.nu{background:none;padding:0;margin:6px 0 2px}
.apx-histo small{display:block;color:var(--mute);font-size:11.5px}
/* Modifier la facture */
.fa-table{width:100%;border-collapse:collapse;font-size:12.5px;margin-top:4px}
.fa-table th{background:#BFDBFE;color:#12355B;font-weight:600;padding:6px 8px;text-align:left;border-bottom:2px solid #2E74B5}
.fa-table th.c,.fa-table td.c{text-align:center}.fa-table th.d,.fa-table td.d{text-align:right;white-space:nowrap}
.fa-table td{padding:4px 6px;border-bottom:1px solid #e5e9f0;vertical-align:middle}
.fa-table td input{padding:5px 7px;font-size:12.5px;border-radius:6px}
.fa-table td input.q{width:62px;text-align:center}.fa-table td input.pu{width:100px;text-align:right}
.fa-table tfoot td{border:none;font-weight:600;padding:7px 8px}
.fa-table tfoot .fa-avant td{font-weight:400;color:var(--mute);padding-top:0;font-size:12px}
.fa-table .vide td{color:var(--mute);text-align:center;padding:12px}
.fa-note{margin:8px 0 0;padding:7px 12px;border-radius:8px;background:#eff6ff;color:#1e40af;font-size:12px}
.ch-fin{display:block;font-size:11.5px;color:var(--mute);font-weight:400;margin-top:1px}
/* Changement de statut véhicule */
.vs-actuel{margin:0 0 10px;color:var(--mute);font-size:13px}
.vs-choix{display:flex;flex-direction:column;gap:6px;margin-bottom:12px}
.vs-opt{display:flex;align-items:flex-start;gap:10px;padding:9px 12px;border:1px solid var(--bord,#e2e8f0);border-radius:10px;cursor:pointer;margin:0}
.vs-opt:hover{background:#f8fafc}
.vs-opt input{margin-top:3px;flex:none;width:auto}
.vs-opt strong{display:block;font-size:13.5px;font-weight:600;color:var(--texte,#1e293b)}
.vs-opt small{display:block;color:var(--mute);font-size:12px;line-height:1.4;margin-top:1px}
.vs-opt:has(input:checked){border-color:#93c5fd;background:#eff6ff}
.vs-opt.courant{opacity:.55;cursor:not-allowed}
.vs-opt .vs-courant{display:none;margin-left:auto;font-size:11px;font-style:normal;color:var(--mute);white-space:nowrap}
.vs-opt.courant .vs-courant{display:inline}
.vs-point{flex:none;width:10px;height:10px;border-radius:50%;margin-top:5px;padding:0}
.vs-point.p-ok{background:#16a34a}.vs-point.p-warn{background:#d97706}.vs-point.p-ko{background:#dc2626}
.vs-alerte{margin:10px 0 0;padding:8px 12px;border-radius:8px;background:#fef2f2;color:#991b1b;font-size:12.5px}
.vs-info{display:flex;align-items:center;gap:8px;min-height:34px}
.btn.danger{background:#b91c1c;border-color:#b91c1c}
.lien-btn{white-space:nowrap;background:none;border:none;padding:0;color:var(--bleu,#1d4ed8);font-size:12.5px;cursor:pointer;text-decoration:underline}
</style>
@endpush
@section('contenu')
@php
$ic = fn(string $d, int $s=17) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>';
$icCar = $ic('<rect x="1" y="6" width="22" height="12" rx="3"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/><path d="M5 10h14"/>');
$icWrench = $ic('<path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>');
$icWallet = $ic('<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M16 12h2"/>');
$icCalCheck = $ic('<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M9 16l2 2 4-4"/>');
$icAlert = $ic('<path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>');
$icLieu = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>';
$icStatutV = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v6"/><path d="M18.4 6.6a9 9 0 11-12.8 0"/></svg>';
$icEdit = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>';
$icFacture = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2-3-2z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>';
$icDel = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>';
$icPlus = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>';
$icEye = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
$icUser = $ic('<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>');
$icDepense = $ic('<path d="M2 7h20M5 7v12a2 2 0 002 2h10a2 2 0 002-2V7M9 11v4M15 11v4M10 3h4l1 4H9l1-4z"/>');

$estDG = auth()->user()->aRole('direction');
$avecLieu = \Illuminate\Support\Facades\Schema::hasTable('localisations_parc');
// Ajout à la volée d'une valeur absente d'une liste (la direction consulte sans modifier)
$modalite = fn(string $cat) => $estDG ? '' : 'data-modalite="' . $cat . '" data-modalite-url="' . route('parc.modalites.store') . '" data-modalite-nom="' . e(\App\Models\TypeParc::LISTES[$cat][4]) . '"';
$estChargeOps = auth()->user()->estAdmin();

$marques = $vehicules->pluck('marque')->filter()->unique()->sort()->values()->toArray();
$marquesSugg = array_unique(array_merge($marques, ['Toyota', 'Hyundai', 'Kia', 'Renault', 'Peugeot', 'Suzuki', 'Nissan', 'Mitsubishi']));
sort($marquesSugg);
@endphp

@include('parc._lieu_js')
@if(auth()->user()->estAdmin())@include('parc._selection')@endif
<datalist id="dl-marques">@foreach($marquesSugg as $m)<option value="{{ $m }}">@endforeach</datalist>

<div class="{{ $estDG ? 'dg-mode' : '' }}">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;flex-wrap:wrap;gap:8px">
    <h2 style="display:flex;align-items:center;gap:8px">{!! $icCar !!} Parc automobile</h2>
    <div class="header-actions">
        <a href="{{ route('reporting.parc') }}" class="btn sm sec" title="Reporting parc">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg> Reporting
        </a>
        @if(auth()->user()->estAdmin() && auth()->user()->peutGererParc())
        <a href="{{ route('admin.parc-parametres.index') }}" class="btn sm sec" title="Paramétrage du parc">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg> Param.
        </a>
        @endif
    </div>
</div>
<div class="crumb">Opérations &rsaquo; Parc automobile</div>

@if($errors->has('pieces'))<div class="alerte ko">{{ $errors->first('pieces') }}</div>@endif
@foreach(['selection', 'ids', 'motif_suppression'] as $_cleErr)@if($errors->has($_cleErr))<div class="alerte ko">{{ $errors->first($_cleErr) }}</div>@break @endif @endforeach
@if(session('succes'))<div class="alerte ok">{!! $ic('<path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',16) !!} {{ session('succes') }}</div>@endif

{{-- KPI --}}
{{-- Période affichée : exercice (05 → 04) ou période libre, comme au tableau de bord --}}
<div class="parc-periode">
    <div class="titre">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <span>Période : <strong>{{ isset($exercicesParc[$exercice]) ? \App\Services\ExerciceParc::nom($exercice) : ($exDebut ? 'du ' . $exDebut->format('d/m/Y') . ' au ' . $exFin->format('d/m/Y') : 'toutes les périodes') }}</strong>@if($exercice === $exerciceCourant) <span class="ex">en cours</span>@endif</span>
        @if($exercice !== $exerciceCourant)<a class="reinit" href="{{ route('parc.index', ['tab' => request('tab')]) }}">Revenir à l'exercice en cours</a>@endif
    </div>
    <form method="GET" action="{{ route('parc.index') }}" id="form-exercice">
        <input type="hidden" name="tab" id="ex-tab" value="{{ request('tab') }}">
        @if(request('date_recette'))<input type="hidden" name="date_recette" value="{{ request('date_recette') }}">@endif
        <input type="hidden" name="exercice" id="ex-cle" value="{{ $exercice === 'periode' ? '' : $exercice }}">
        <select id="sel-exercice" aria-label="Exercice" onchange="choisirExercice(this)">
            <option value="">Exercice…</option>
            @foreach($exercicesParc as $cle => $ex)
            <option value="{{ $cle }}" data-du="{{ $ex['debut'] }}" data-au="{{ $ex['fin'] }}" @selected($exercice === $cle)>{{ \App\Services\ExerciceParc::nom($cle) }}{{ $cle === $exerciceCourant ? ' (en cours)' : '' }}</option>
            @endforeach
            <option value="tous" @selected($exercice === 'tous')>Toutes les périodes</option>
        </select>
        <label for="ex-du">du</label><input type="date" id="ex-du" name="du" value="{{ $exDebut?->toDateString() }}">
        <label for="ex-au">au</label><input type="date" id="ex-au" name="au" value="{{ $exFin?->toDateString() }}">
        <button type="submit" onclick="document.getElementById('ex-cle').value='';changerExercice(false)">Afficher</button>
    </form>
</div>
@include('parc._indicateurs')

{{-- Navigation : l'accueil « Aujourd'hui », puis deux espaces (Flotte, Finances) et leurs sous-onglets --}}
@php
    $nbAFaire = count(array_filter([
        !empty($alertesManquants), $accueil['pannes']->isNotEmpty(), collect($echeancier)->whereIn('alerte', ['en_retard', 'proche'])->isNotEmpty(),
        $docsARenouveler->isNotEmpty(), $accueil['penalites']->isNotEmpty(), $accueil['recouvrements']->isNotEmpty(),
    ]));
    $alerteFlotte = ($kpi['pannes_ouvertes'] ?? 0) + ($kpi['echeances_retard'] ?? 0);
    $alerteFinances = $accueil['penalites']->count() + $accueil['recouvrements']->count();
@endphp
<nav class="parc-nav" aria-label="Espaces du parc">
    <div class="espaces" role="tablist">
        <button type="button" class="espace" data-espace="accueil" onclick="changerOnglet('accueil')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            Aujourd'hui
        </button>
        <button type="button" class="espace" data-espace="flotte" onclick="ouvrirEspace('flotte')" title="Véhicules, chauffeurs, entretien, pannes">
            {!! $icCar !!} Flotte @if($alerteFlotte)<span class="pill p-ko">{{ $alerteFlotte }}</span>@endif
        </button>
        <button type="button" class="espace" data-espace="finances" onclick="ouvrirEspace('finances')" title="Recettes, recouvrements, pénalités, dépenses, emprunts, prêts, ressources">
            {!! $icWallet !!} Finances @if($alerteFinances)<span class="pill p-ko">{{ $alerteFinances }}</span>@endif
        </button>
    </div>
    <div class="sous-onglets tab-bar" data-espace="flotte">
    <button class="tab-btn" data-onglet="vehicules" onclick="changerOnglet('vehicules')">{!! $icCar !!} Véhicules <span class="pill p-cours">{{ $vehicules->count() }}</span></button>
    <button class="tab-btn" data-onglet="chauffeurs" onclick="changerOnglet('chauffeurs')">{!! $icUser !!} Chauffeurs <span class="pill p-cours">{{ $chauffeurs->count() }}</span></button>
    <button class="tab-btn" data-onglet="maint" onclick="changerOnglet('maint')">{!! $icCalCheck !!} Maintenance @if($kpi['echeances_retard']>0)<span class="pill p-ko">{{ $kpi['echeances_retard'] }}</span>@endif</button>
    <button class="tab-btn" data-onglet="pannes" onclick="changerOnglet('pannes')">{!! $icWrench !!} Pannes @if($kpi['pannes_ouvertes']>0)<span class="pill p-ko">{{ $kpi['pannes_ouvertes'] }}</span>@endif</button>
    <button class="tab-btn" data-onglet="carte" onclick="changerOnglet('carte')" title="Pannes, maintenances et pénalités sur la carte"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg> Carte</button>
    </div>
    <div class="sous-onglets tab-bar" data-espace="finances">
    <button class="tab-btn" data-onglet="recettes" onclick="changerOnglet('recettes')">{!! $icWallet !!} Recettes</button>
    <button class="tab-btn" data-onglet="recouv" onclick="changerOnglet('recouv')">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M16 12h2"/></svg>
        Recouvrements @if(($recouvrements ?? collect())->where('statut','actif')->count()>0)<span class="pill p-ko">{{ ($recouvrements ?? collect())->where('statut','actif')->count() }}</span>@endif</button>
    <button class="tab-btn" data-onglet="penal" onclick="changerOnglet('penal')">{!! $icAlert !!} Pénalités @if($kpi['penalites_non_payees']>0)<span class="pill p-ko">{{ $kpi['penalites_non_payees'] }}</span>@endif</button>
    <button class="tab-btn" data-onglet="depenses" onclick="changerOnglet('depenses')">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 7h20M5 7v12a2 2 0 002 2h10a2 2 0 002-2V7M9 11v4M15 11v4M10 3h4l1 4H9l1-4z"/></svg>
        Dépenses bureau <span class="pill p-cours">{{ ($depenses ?? collect())->count() }}</span></button>
    <button class="tab-btn" data-onglet="emprunts" onclick="changerOnglet('emprunts')">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
        Emprunts @if(($emprunts ?? collect())->where('statut','en_cours')->count()>0)<span class="pill p-ko">{{ ($emprunts ?? collect())->where('statut','en_cours')->count() }}</span> @endif</button>
    <button class="tab-btn" data-onglet="prets" onclick="changerOnglet('prets')">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
        Prêts @if(($pretsAccordes ?? collect())->where('statut','en_cours')->count()>0)<span class="pill p-ko">{{ ($pretsAccordes ?? collect())->where('statut','en_cours')->count() }}</span> @endif</button>
    <button class="tab-btn" data-onglet="ressources" onclick="changerOnglet('ressources')">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        Ressources <span class="pill p-cours">{{ ($autresRessources ?? collect())->count() }}</span></button>
    </div>
</nav>

{{-- ==================== ACCUEIL « AUJOURD'HUI » ==================== --}}
<div class="tab-panel actif" id="tab-accueil">
    @include('parc._accueil')
</div>

{{-- ==================== TAB VÉHICULES ==================== --}}
<div class="tab-panel" id="tab-vehicules">
    <div class="apx-zone" id="apx-vehicules" data-apx-zone hidden>
        <div class="apx-zone-tete"><span>Aperçu</span><button type="button" onclick="fermerApercu(this)" aria-label="Fermer l'aperçu">&times;</button></div>
        <div class="apx-corps"></div>
    </div>
    <div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
        <h3>{!! $icCar !!} Véhicules <span class="pill p-cours">{{ $vehicules->count() }}</span></h3>
        @if(!$estDG)<button class="btn sm" onclick="document.getElementById('dlg-vehicule').showModal()">{!! $icPlus !!} Véhicule</button>@endif
    </div>
    @include('parc._filtre', ['cible' => 'tbl-vehicules', 'champs' => [
        'categorie' => ['Toutes catégories', ['taxi' => 'Taxi', 'vtc' => 'VTC']],
        'statut' => ['Tous les statuts', collect(\App\Models\Vehicule::STATUTS)->map(fn($s) => $s[0])->all()],
        'chauffeur' => true, 'recherche' => 'Immatriculation, marque…']])

    <table id="tbl-vehicules">
    <thead><tr><th>Immatriculation</th><th>Cat.</th><th>Marque / Modèle</th><th>Chauffeur</th><th>Km</th><th>Mise en service</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    @forelse($vehicules as $v)
    <tr data-ligne class="apx-ligne-clic" data-apercu="vehicule-{{ $v->id }}" onclick="if(!event.target.closest('button,a,form'))ouvrirApercu('vehicule', {{ $v->id }})" data-categorie="{{ $v->categorie }}" data-statut="{{ $v->statut }}" data-chauffeur="{{ $v->chauffeurs->where('pivot.actif', true)->map(fn($c) => $c->nomComplet())->join('|') }}">
        <td><strong>{{ $v->immatriculation }}</strong></td>
        <td><span class="cat-pill cat-{{ $v->categorie }}">{{ $v->categorieLabel() }}</span></td>
        <td>{{ $v->marque }} {{ $v->modele }}</td>
        @php $chAff = $v->chauffeurs->where('pivot.actif', true); @endphp
        <td>{{ $chAff->isNotEmpty() ? $chAff->map(fn($c) => $c->nomComplet())->join(', ') : '—' }}</td>
        <td>{{ $v->kilometrage ? number_format($v->kilometrage, 0, ',', ' ') : '—' }}</td>
        <td>{{ $v->date_mise_en_service ? $v->date_mise_en_service->format('d/m/Y') : '—' }}</td>
        <td><span class="pill {{ $v->statutClasse() }}">{{ $v->statutLabel() }}</span></td>
        <td>
            <div class="act-row">
                <button class="act-btn info" title="Aperçu : informations et documents" aria-label="Aperçu" onclick="event.stopPropagation();ouvrirApercu('vehicule', {{ $v->id }})">{!! $icEye !!}</button>
                @include('parc._doc_btn', ['t' => 'vehicule', 'id' => $v->id])
                @if(!$estDG)<button class="act-btn" title="Modifier" aria-label="Modifier" onclick="editVehicule({{ $v->id }})">{!! $icEdit !!}</button>
                <button class="act-btn" title="Changer le statut (en service, immobilisé, hors service)" aria-label="Changer le statut" onclick="event.stopPropagation();changerStatutVehicule({{ $v->id }})">{!! $icStatutV !!}</button>@endif
                @if(auth()->user()->estAdmin())
                <form method="POST" action="{{ route('parc.vehicules.destroy', $v) }}" onsubmit="return demanderMotifSuppression(this,'ce véhicule')">@csrf @method('DELETE')
                    <input type="hidden" name="motif_suppression" class="motif-suppr-input">
                    <button class="act-btn del">{!! $icDel !!}</button>
                </form>
                @endif
            </div>
        </td>
    </tr>
    @empty
    <tr><td colspan="8" class="empty-msg">Aucun véhicule enregistré.</td></tr>
    @endforelse
    </tbody>
    </table>
    </div>
</div>

{{-- ==================== TAB PANNES ==================== --}}
<div class="tab-panel" id="tab-carte">
    @include('parc._carte')
</div>

<div class="tab-panel" id="tab-pannes">
    <div class="apx-zone" id="apx-pannes" data-apx-zone hidden>
        <div class="apx-zone-tete"><span>Aperçu</span><button type="button" onclick="fermerApercu(this)" aria-label="Fermer l'aperçu">&times;</button></div>
        <div class="apx-corps"></div>
    </div>
    @include('parc._reports', ['onglet' => 'pannes'])
    <div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
        <h3>{!! $icWrench !!} Pannes @if($kpi['pannes_ouvertes']>0)<span class="pill p-ko">{{ $kpi['pannes_ouvertes'] }} ouverte{{ $kpi['pannes_ouvertes'] > 1 ? 's' : '' }}</span>@endif</h3>
        @if(!$estDG)<button class="btn sm" onclick="document.getElementById('dlg-panne').showModal()">{!! $icPlus !!} Panne</button>@endif
    </div>
    @php
        $pnOuvertes = $pannes->where('statut', '!=', 'cloturee');
        $pnCloturees = $pannes->where('statut', 'cloturee');
        $pnDelai = $pnCloturees->whereNotNull('delai_resolution')->avg('delai_resolution');
        // Ouvertes d'abord (la plus urgente puis la plus ancienne), puis l'historique, le plus récent en tête
        $rangUrg = ['critique' => 0, 'haute' => 1, 'moyenne' => 2, 'faible' => 3];
        $pannesTriees = $pnOuvertes->sortBy(fn($x) => [$rangUrg[$x->urgence] ?? 9, $x->date_declaration?->timestamp ?? 0])
            ->concat($pnCloturees->sortByDesc(fn($x) => $x->date_declaration?->timestamp ?? 0));
        $etapes = ['declaree' => 'Déclarée', 'en_diagnostic' => 'Diagnostic', 'en_intervention' => 'Intervention', 'cloturee' => 'Clôturée'];
    @endphp
    @if($pannes->isNotEmpty())
    <div class="totaux-parc">
        <span>Ouvertes<strong style="color:{{ $pnOuvertes->count() ? 'var(--ko)' : 'var(--ok)' }}">{{ $pnOuvertes->count() }}</strong></span>
        <span>Clôturées<strong>{{ $pnCloturees->count() }}</strong></span>
        <span>Coût des réparations<strong>{{ number_format($pannes->sum('cout_reel'), 0, ',', ' ') }} F</strong></span>
        <span>Délai moyen<strong>{{ $pnDelai !== null ? round($pnDelai, 1) . ' j' : '—' }}</strong></span>
    </div>
    @endif
    @include('parc._filtre', ['cible' => 'tbl-pannes', 'champs' => [
        'vehicule' => true,
        'statut' => ['Tous les statuts', ['ouverte' => 'Non clôturées', 'declaree' => 'Déclarée', 'en_diagnostic' => 'En diagnostic', 'en_intervention' => 'En intervention', 'cloturee' => 'Clôturée']],
        'type' => ['Toutes urgences', ['critique' => 'Critique', 'haute' => 'Haute', 'moyenne' => 'Moyenne', 'faible' => 'Faible']],
        'recherche' => 'Description, diagnostic…']])

    <table id="tbl-pannes">
    <thead><tr><th>Véhicule</th><th>Déclarée le</th><th>Panne</th><th>Urgence</th><th>Avancement</th><th class="dr">Coût</th><th class="dr">Délai</th><th></th></tr></thead>
    <tbody>
    @forelse($pannesTriees as $p)
    <tr data-ligne class="apx-ligne-clic" data-apercu="panne-{{ $p->id }}" onclick="if(!event.target.closest('button,a,form'))ouvrirApercu('panne', {{ $p->id }})" data-date="{{ $p->date_declaration?->format('Y-m-d') }}" data-vehicule="{{ $p->vehicule_id }}" data-statut="{{ $p->statut }}{{ $p->statut !== 'cloturee' ? '|ouverte' : '' }}" data-type="{{ $p->urgence }}" data-montant="{{ (int) $p->cout_reel }}">
        @php
            $ouverte = $p->statut !== 'cloturee';
            $depuis = $p->date_declaration ? (int) $p->date_declaration->copy()->startOfDay()->diffInDays(today()) : null;
            $rangEtape = array_search($p->statut, array_keys($etapes), true);
        @endphp
        <td class="pn-veh"><strong>{{ $p->vehicule->immatriculation ?? '?' }}</strong><span>{{ $p->vehicule?->categorieLabel() }}</span></td>
        <td class="pn-date">{{ $p->date_declaration ? $p->date_declaration->format('d/m/Y') : '—' }}@if($ouverte && $depuis !== null)<span class="{{ $depuis > 7 ? 'ko' : '' }}">{{ $depuis === 0 ? "aujourd'hui" : 'il y a ' . $depuis . ' j' }}</span>@endif</td>
        <td class="pn-desc"><span>{{ Str::limit($p->description, 70) }}</span>@if($p->diagnostic)<em>{{ Str::limit($p->diagnostic, 70) }}</em>@endif</td>
        <td><span class="pn-urg u-{{ $p->urgence }}"><i></i>{{ ucfirst($p->urgence) }}</span></td>
        <td>
            <span class="pn-etapes" title="{{ $p->statutLabel() }}">@foreach($etapes as $cle => $lib)<i class="{{ $rangEtape !== false && $loop->index <= $rangEtape ? 'fait' : '' }} {{ $cle === 'cloturee' && $p->statut === 'cloturee' ? 'clos' : '' }}"></i>@endforeach</span>
            <span class="pn-etape-lib {{ $ouverte ? '' : 'clos' }}">{{ $p->statutLabel() }}</span>
        </td>
        <td class="dr nw">{{ $p->cout_reel ? number_format($p->cout_reel, 0, ',', ' ') . ' F' : '—' }}@if($p->emprunt_id)<span class="pill p-ko pn-emp">Emprunt</span>@endif</td>
        <td class="dr nw">{{ $p->delai_resolution !== null ? $p->delai_resolution . ' j' : '—' }}</td>
        <td>
            <div class="act-row">
                <button class="act-btn info" title="Aperçu : détail, photos et pièces" aria-label="Aperçu" onclick="event.stopPropagation();ouvrirApercu('panne', {{ $p->id }})">{!! $icEye !!}</button>
                @include('parc._doc_btn', ['t' => 'panne', 'id' => $p->id])
                @if($p->statut !== 'cloturee')
                <button class="act-btn" title="Statuer" onclick="statuerPanne({{ $p->id }})" style="color:var(--accent)">{!! $icWrench !!}</button>
                @elseif(!$estDG)
                <button class="act-btn" title="Modifier la facture" aria-label="Modifier la facture" onclick="event.stopPropagation();modifierFacture('panne', {{ $p->id }})">{!! $icFacture !!}</button>
                @endif
                @if(!$estDG && $avecLieu)<button class="act-btn lieu-act{{ $p->localisation?->estConfirmee() ? ' ok' : '' }}" title="{{ $p->localisation?->estConfirmee() ? 'Lieu confirmé sur le terrain : voir ou corriger' : 'Lieu : indiquer ou confirmer sur le terrain' }}" aria-label="Lieu" onclick="confirmerLieu('panne', {{ $p->id }})">{!! $icLieu !!}</button>@endif
                <button class="act-btn" title="Modifier" onclick="editPanne({{ $p->id }})">{!! $icEdit !!}</button>
                @if(auth()->user()->estAdmin())
                <form method="POST" action="{{ route('parc.pannes.destroy', $p) }}" onsubmit="return demanderMotifSuppression(this,'cette panne')">@csrf @method('DELETE')
                    <input type="hidden" name="motif_suppression" class="motif-suppr-input">
                    <button class="act-btn del">{!! $icDel !!}</button>
                </form>
                @endif
            </div>
        </td>
    </tr>
    @empty
    <tr><td colspan="8" class="empty-msg">Aucune panne enregistrée.</td></tr>
    @endforelse
    </tbody>
    </table>
    </div>
</div>

{{-- ==================== TAB RECETTES ==================== --}}
<div class="tab-panel" id="tab-recettes">

    {{-- ===== ALERTES JOURS MANQUANTS (compact) ===== --}}
    @if(!empty($alertesManquants))
    <div style="margin-bottom:12px">
        <div onclick="document.getElementById('alertes-detail').style.display=document.getElementById('alertes-detail').style.display==='none'?'':'none'" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:5px 12px;font-size:12px;color:#991b1b">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#dc2626" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <strong>{{ count($alertesManquants) }} jour(s) incomplet(s)</strong>
            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
        </div>
        <div id="alertes-detail" style="display:none;margin-top:6px">
            @foreach($alertesManquants as $am)
            <div style="display:flex;align-items:center;gap:8px;padding:4px 0;font-size:12px;color:#991b1b;border-bottom:1px solid #fef2f2">
                <span style="min-width:90px;font-weight:600">{{ $am['date_label'] }}</span>
                <span style="flex:1;color:#6b7280">{{ $am['count'] }} véh. : {{ $am['vehicules'] }}</span>
                <a href="{{ route('parc.index', ['tab' => 'recettes', 'date_recette' => $am['date']]) }}" class="btn sm" style="padding:2px 8px;font-size:10px">Saisir</a>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ===== SÉLECTION DATE ===== --}}
    @php
        $dateJourCarbon = \Carbon\Carbon::parse($dateJour);
        $jourLabel = $dateJourCarbon->translatedFormat('l d F Y');
        $estAujourdhui = $dateJourCarbon->isToday();
        $typeJourGrille = $dateJourCarbon->isSunday() ? 'dimanche' : 'ouvrable';
        $nbSaisis = collect($grilleJour)->where('deja_saisi', true)->count();
        $nbTotal = count($grilleJour);
        $tousValides = $nbSaisis === $nbTotal && $nbTotal > 0;
    @endphp

    @php $estHier = $dateJourCarbon->isSameDay(\Carbon\Carbon::yesterday()); @endphp
    <div class="panel-head" style="flex-wrap:wrap;gap:10px">
        <h3>{!! $icWallet !!} Recettes du {{ $dateJourCarbon->translatedFormat('l j F') }}
            <span class="pill {{ $tousValides ? 'p-ok' : ($nbSaisis > 0 ? 'p-cours' : 'p-ko') }}">{{ $nbSaisis }}/{{ $nbTotal }} saisie(s)</span>
            @if($estHier)<span class="pill p-cours" title="Par défaut : la recette versée est celle de la veille">Veille</span>@endif
            @if($typeJourGrille === 'dimanche')<span class="pill p-warn">Dimanche : VTC au repos, taxi 5 000 F</span>@endif
        </h3>
        <form method="GET" action="{{ route('parc.index') }}" style="display:flex;align-items:center;gap:8px">
            <input type="hidden" name="tab" value="recettes">
            <a href="{{ route('parc.index', ['tab' => 'recettes', 'date_recette' => $dateJourCarbon->copy()->subDay()->format('Y-m-d')]) }}" class="btn sm sec" style="padding:4px 10px">&larr;</a>
            <input type="date" name="date_recette" value="{{ $dateJour }}" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px">
            <a href="{{ route('parc.index', ['tab' => 'recettes', 'date_recette' => $dateJourCarbon->copy()->addDay()->format('Y-m-d')]) }}" class="btn sm sec" style="padding:4px 10px">&rarr;</a>
            @php $hierDate = \Carbon\Carbon::yesterday(); @endphp
            @if(!$dateJourCarbon->isSameDay($hierDate))
            <a href="{{ route('parc.index', ['tab' => 'recettes']) }}" class="btn sm sec" style="padding:4px 10px;font-size:11px">Hier</a>
            @endif
        </form>
        <div style="display:flex;gap:8px;align-items:center;margin-left:auto">
            @if(!$estDG)
            <button type="button" class="btn sm" onclick="ouvrirSaisieIndiv()" style="background:var(--accent);color:#fff">
                {!! $ic('M12 5v14 M5 12h14', 14) !!} Saisie individuelle
            </button>
            @endif
            <button type="button" class="btn sm sec" onclick="ouvrirHistoRecettes()">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Historique
            </button>
        </div>
    </div>

    {{-- Erreurs de validation --}}
    @if($errors->any())
    <div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:10px 14px;margin-bottom:12px">
        @foreach($errors->all() as $err)
        <div style="font-size:12.5px;color:#b91c1c">{{ $err }}</div>
        @endforeach
    </div>
    @endif

    {{-- ===== FORMULAIRE + RECAPITULATIF RECETTES ===== --}}
    @php
        $chauffeursPending = collect($grilleJour)->filter(fn($g) => !$g['deja_saisi'] && ($g['chauffeur_actif'] ?? true) && !($g['vehicule_pris_par'] ?? null));
        $chauffeursFaits = collect($grilleJour)->filter(fn($g) => $g['deja_saisi']);
        $totalRecJour = $chauffeursFaits->sum(fn($g) => $g['recette']->recette ?? 0);
        $totalObjJour = $chauffeursFaits->sum(fn($g) => $g['recette']->objectif ?? 0);
        $totalPtgJour = $chauffeursFaits->sum(fn($g) => $g['recette']->pointage ?? 0);
    @endphp

    {{-- ===== SAISIE : chauffeurs à saisir ; la saisie s'ouvre dans une fenêtre compacte ===== --}}
    @if(!$estDG)
    @if($chauffeursPending->isEmpty() && $nbTotal > 0)
    <div class="panneau" style="display:flex;align-items:center;gap:10px;margin-bottom:14px;color:#166534;font-size:13px">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="var(--ok)" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span><strong>Journée complète</strong> : {{ $nbTotal }} recette(s) enregistrée(s), total {{ number_format($totalRecJour, 0, ',', ' ') }} F.</span>
    </div>
    @else
    @php
        $nomsGrille = collect($grilleJour)->filter(fn($g) => !$g['deja_saisi'] && ($g['chauffeur_actif'] ?? true) && !($g['vehicule_pris_par'] ?? null) && $g['chauffeur']);
        // Chauffeurs actifs absents de la grille du jour (nom complet = prénom + nom), hors ceux déjà saisis
        $dejaSaisis = collect($grilleJour)->where('deja_saisi', true)->pluck('chauffeur')->all();
        $autresChauff = $chauffeurs->where('statut', 'actif')
            ->reject(fn($c) => $nomsGrille->pluck('chauffeur')->contains($c->nomComplet()) || in_array($c->nomComplet(), $dejaSaisis, true));
    @endphp
    <div class="panneau" style="margin-bottom:14px">
        <div class="sr-tete">
            <h4>À saisir <span class="pill p-cours">{{ $nomsGrille->count() }}</span></h4>
            @if($autresChauff->isNotEmpty())
            <select class="sr-autre" onchange="if(this.value){srChoisir(this.value);this.value='';}" aria-label="Autre chauffeur">
                <option value="">Autre chauffeur…</option>
                @foreach($autresChauff as $ac)<option value="{{ $ac->nomComplet() }}">{{ $ac->nomComplet() }}</option>@endforeach
            </select>
            @endif
        </div>
        <div class="sr-cartes" id="sr-cartes">
            @foreach($nomsGrille as $g)
            <button type="button" class="sr-carte {{ $g['est_repos'] ? 'repos' : '' }}" data-nom="{{ $g['chauffeur'] }}" onclick="srChoisir(this.dataset.nom)">
                <span class="ini">{{ mb_strtoupper(collect(explode(' ', $g['chauffeur']))->filter()->take(2)->map(fn($m) => mb_substr($m, 0, 1))->join('')) }}</span>
                <span class="t"><b>{{ $g['chauffeur'] }}</b><span>{{ $g['vehicule']->immatriculation }} · {{ $g['est_repos'] ? 'repos' : ($g['objectif'] > 0 ? number_format($g['objectif'], 0, ',', ' ') . ' F' : 'sans objectif') }}</span></span>
            </button>
            @endforeach
        </div>
    </div>

    <dialog id="dlg-sr" class="dlg-sr" aria-label="Saisie de recette">
    <form method="POST" action="{{ route('parc.recettes.store') }}" id="form-saisie-recette" onsubmit="return validerFormSaisie()">
        @csrf
        <input type="hidden" name="saisie" value="sr">
        <input type="hidden" name="vehicule_id" id="sr-vehic">
        <input type="hidden" id="sr-vehic-label">
        {{-- Chauffeur choisi (liste masquée : elle porte la valeur envoyée et l'objectif de chacun) --}}
        <select name="chauffeur" id="sr-chauff" required onchange="onSrChauffeurChange()" hidden>
            <option value="">--</option>
            @foreach($nomsGrille as $g)
            <option value="{{ $g['chauffeur'] }}" data-vid="{{ $g['vehicule']->id }}" data-vimmat="{{ $g['vehicule']->immatriculation }}" data-objectif="{{ $g['objectif'] }}" data-repos="{{ $g['est_repos'] ? '1' : '0' }}">{{ $g['chauffeur'] }}</option>
            @endforeach
            @foreach($autresChauff as $ac)
            @php $acVeh = $ac->vehicules->first(); @endphp
            <option value="{{ $ac->nomComplet() }}" data-vid="{{ $acVeh->id ?? '' }}" data-vimmat="{{ $acVeh->immatriculation ?? '' }}" data-objectif="0" data-repos="0">{{ $ac->nomComplet() }}</option>
            @endforeach
        </select>

        <div class="sr-entete" id="sr-objectif-info">
            <div><strong id="sr-nom"></strong><span id="sr-obj-label"></span></div>
            <button type="button" class="sr-fermer" onclick="srFermer()" aria-label="Fermer">&times;</button>
        </div>

        <div class="sr-corps">
            <div class="rec-err" id="sr-erreur" role="alert" hidden></div>
            <label for="sr-recette">Recette encaissée</label>
            <div class="sr-montant"><input type="number" name="recette" id="sr-recette" min="0" required placeholder="0" inputmode="numeric"><span>F</span></div>
            <div id="sr-ecart-info" class="sr-ecart" style="display:none"></div>

            <div class="sr-ligne">
                <div><label for="sr-pointage">Pointage</label><input type="number" name="pointage" id="sr-pointage" min="0" value="0" required></div>
                <div id="sr-mode-wrap"><label for="sr-mode">Mode de remise</label>
                    <select data-pastilles name="mode_remise" id="sr-mode">
                        <option value="">Choisir…</option><option value="especes">Espèces</option><option value="mobile_money">Mobile Money</option><option value="cheque">Chèque</option><option value="virement">Virement</option><option value="autre">Autre</option>
                    </select></div>
            </div>

            {{-- Écart à justifier : n'apparaît qu'en cas de déficit ou de recette nulle --}}
            <div id="sr-motif-zone" class="sr-motif" style="display:none">
                <label for="sr-motif" id="sr-motif-label">Motif</label>
                <select data-pastilles name="motif_absence" id="sr-motif" {!! $modalite('motif_absence') !!}>
                    <option value="">Choisir un motif…</option>
                    @foreach($motifsAbsence as $ma)<option value="{{ $ma->code }}">{{ $ma->libelle }}</option>@endforeach
                </select>
                <div id="sr-perspective-zone" style="display:none">
                    <textarea name="perspective" id="sr-perspective" rows="2" placeholder="Comment rattraper ce déficit ? (facultatif)"></textarea>
                </div>
                <div id="sr-validation-zone" class="sr-valid" style="display:none">
                    <span>Justification</span>
                    <label><input type="radio" name="justification_valable" value="0" checked> Non valable</label>
                    <label><input type="radio" name="justification_valable" value="1"> Valable</label>
                </div>
                <div class="rec-suite" id="sr-suite"></div>
            </div>

            <details class="sr-plus">
                <summary>Observation, date, contrôle</summary>
                <textarea name="observations" id="sr-obs" rows="2" placeholder="Note complémentaire (facultatif)"></textarea>
                <div class="sr-ligne">
                    <div><label for="sr-date">Recette du</label><input type="date" name="date" id="sr-date" value="{{ $dateJour }}" required max="{{ date('Y-m-d') }}" onchange="onSrDateChange()"></div>
                    <div><label for="sr-ctrl">Contrôlée par</label>
                        <select name="controle_par" id="sr-ctrl">
                            <option value="">—</option>
                            @foreach($collaborateurs as $u)<option value="{{ $u->name }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>@endforeach
                        </select></div>
                </div>
            </details>
        </div>

        <div class="sr-pied">
            <span>{{ $chauffeursPending->count() }} restant(s)</span>
            <button type="button" class="btn sec" onclick="srFermer()">Annuler</button>
            <button class="btn" id="sr-btn-submit">{{ $chauffeursPending->count() > 1 ? 'Enregistrer et suivant' : 'Enregistrer' }}</button>
        </div>
    </form>
    </dialog>
    @endif
    @endif

    {{-- ===== RECAPITULATIF DU JOUR (toujours visible, en premier) ===== --}}
    @if($chauffeursFaits->count() > 0)
    <div style="margin-bottom:16px">
        {{-- En-tete recap avec totaux --}}
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;flex-wrap:wrap">
            {!! $ic('M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z M14 2v6h6 M16 13H8 M16 17H8', 16) !!}
            <span style="font-size:14px;font-weight:700;color:var(--bleu)">Saisies du jour</span>
            <span class="pill {{ $tousValides ? 'p-ok' : 'p-cours' }}">{{ $nbSaisis }}/{{ $nbTotal }}</span>
            <span style="margin-left:auto;font-size:12px;color:var(--mute)">
                Total : <strong style="color:var(--bleu)">{{ number_format($totalRecJour, 0, ',', ' ') }} F</strong>
                @if($totalPtgJour > 0) + {{ number_format($totalPtgJour, 0, ',', ' ') }} F ptg @endif
            </span>
        </div>

        @include('parc._filtre', ['cible' => 'grille-saisies', 'champs' => [
            'vehicule' => true,
            'statut' => ['Tous les résultats', ['atteint' => 'Objectif atteint', 'justifie' => 'Écart justifié', 'non_atteint' => 'Objectif non atteint']],
            'recherche' => 'Chauffeur, véhicule…']])
        {{-- Cards recettes saisies --}}
        <div id="grille-saisies" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:10px">
        @foreach($grilleJour as $i => $g)
            @if($g['deja_saisi'])
            @php
                $rv = $g['vehicule'];
                $rc = $g['recette'];
                $ecOk = ($rc->ecart ?? 0) >= 0;
                $statutMotif = $rc->statut_motif ?? (($rc->justification_valable ?? false) ? 'valide' : 'en_attente');
                $borderColor = $ecOk ? '#86efac' : ($statutMotif === 'valide' ? '#fde68a' : '#fca5a5');
            @endphp
            <div data-ligne data-vehicule="{{ $rv->id }}" data-statut="{{ $ecOk ? 'atteint' : ($statutMotif === 'valide' ? 'justifie' : 'non_atteint') }}" data-montant="{{ (int) ($rc->recette ?? 0) }}" style="background:var(--carte);border:1px solid {{ $borderColor }};border-radius:10px;padding:12px 14px;position:relative;transition:box-shadow .15s" onmouseenter="this.style.boxShadow='0 2px 8px rgba(0,0,0,.08)'" onmouseleave="this.style.boxShadow='none'">
                {{-- Ligne 1 : chauffeur + statut --}}
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                    <div style="display:flex;align-items:center;gap:6px">
                        <div style="width:28px;height:28px;border-radius:50%;background:{{ $ecOk ? '#dcfce7' : '#fef2f2' }};display:flex;align-items:center;justify-content:center">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="{{ $ecOk ? '#16a34a' : '#dc2626' }}" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <div>
                            <div style="font-size:13px;font-weight:700;color:var(--texte)">{{ $g['chauffeur'] ?: 'Sans chauffeur' }}</div>
                            <div style="font-size:11px;color:var(--mute)">{{ $rv->immatriculation }}</div>
                        </div>
                    </div>
                    @if($ecOk)
                    <span class="pill p-ok" style="font-size:10px">Atteint</span>
                    @elseif($statutMotif === 'valide')
                    <span class="pill p-warn" style="font-size:10px">Motif valide</span>
                    @else
                    <span class="pill p-ko" style="font-size:10px">Deficit</span>
                    @endif
                </div>
                {{-- Ligne 2 : montants --}}
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px;text-align:center;padding:6px 0;border-top:1px solid var(--bord);border-bottom:1px solid var(--bord)">
                    <div>
                        <div style="font-size:10px;color:var(--mute);text-transform:uppercase;letter-spacing:.3px">Recette</div>
                        <div style="font-size:14px;font-weight:700;color:var(--bleu)">{{ number_format($rc->recette, 0, ',', ' ') }}</div>
                    </div>
                    <div>
                        <div style="font-size:10px;color:var(--mute);text-transform:uppercase;letter-spacing:.3px">Objectif</div>
                        <div style="font-size:13px;font-weight:600;color:var(--texte)">{{ number_format($rc->objectif, 0, ',', ' ') }}</div>
                    </div>
                    <div>
                        <div style="font-size:10px;color:var(--mute);text-transform:uppercase;letter-spacing:.3px">Ecart</div>
                        <div style="font-size:13px;font-weight:700;color:{{ $ecOk ? 'var(--ok)' : 'var(--ko)' }}">{{ ($rc->ecart >= 0 ? '+' : '') . number_format($rc->ecart, 0, ',', ' ') }}</div>
                    </div>
                </div>
                {{-- Ligne 3 : details + bouton --}}
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:6px">
                    <div style="font-size:11px;color:var(--mute)">
                        @if(($rc->pointage ?? 0) > 0)<span style="margin-right:8px">Ptg: {{ number_format($rc->pointage, 0, ',', ' ') }} F</span> @endif
                        @if($rc->mode_remise)<span>{{ ucfirst(str_replace('_', ' ', $rc->mode_remise)) }}</span> @endif
                    </div>
                    @if(auth()->user()->estAdmin())
                    <button class="act-btn edit-icon-btn" title="Modifier cette recette" onclick="editRecette({{ $rc->id }})">{!! $ic('M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7 M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z', 15) !!}</button>
                    @endif
                </div>
            </div>
            @endif
        @endforeach
        </div>
    </div>
    @endif


</div>

{{-- ==================== TAB MAINTENANCE ==================== --}}
<div class="tab-panel" id="tab-maint">
    <div class="apx-zone" id="apx-maint" data-apx-zone hidden>
        <div class="apx-zone-tete"><span>Aperçu</span><button type="button" onclick="fermerApercu(this)" aria-label="Fermer l'aperçu">&times;</button></div>
        <div class="apx-corps"></div>
    </div>
    <div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
        <h3>{!! $icCalCheck !!} Maintenance @if($kpi['echeances_retard']>0)<span class="pill p-ko">{{ $kpi['echeances_retard'] }} en retard</span>@endif</h3>
        @if(!$estDG)<button class="btn sm" onclick="document.getElementById('dlg-maint').showModal()">{!! $icPlus !!} Échéance</button>@endif
    </div>
    @php
        $aSuivre = collect($echeancier)->where('alerte', '!=', 'ok');
        $coutTotalMaint = $maintenances->sum('cout');
        $nbInterv = $maintenances->where('cout', '>', 0)->count();
    @endphp
    @php
        $mRetard = $aSuivre->where('alerte', 'en_retard')->count();
        $mProche = $aSuivre->where('alerte', 'proche')->count();
        $aPlanifier = $aSuivre->whereIn('alerte', ['non_planifiee', 'aucune'])->values();
    @endphp
    {{-- Indicateurs du plan d'entretien : chacun mène à ce qu'il compte (filtre de la liste, véhicules à planifier) --}}
    <div class="totaux-parc m-ind">
        <button type="button" class="m-ind-b" onclick="maintFiltre('en_retard')" @disabled(!$mRetard) title="Afficher les entretiens en retard">
            En retard<strong>@if($mRetard)<span class="pr-pt pr-ko"></span>@endif{{ $mRetard }}</strong></button>
        <button type="button" class="m-ind-b" onclick="maintFiltre('proche')" @disabled(!$mProche) title="Afficher les entretiens des 15 prochains jours">
            Sous 15 jours<strong>@if($mProche)<span class="pr-pt pr-warn"></span>@endif{{ $mProche }}</strong></button>
        <button type="button" class="m-ind-b" onclick="document.getElementById('m-planifier').hidden=!document.getElementById('m-planifier').hidden" @disabled($aPlanifier->isEmpty()) title="Véhicules sans prochaine échéance">
            À planifier<strong>@if($aPlanifier->isNotEmpty())<span class="pr-pt pr-ko"></span>@endif{{ $aPlanifier->count() }}</strong></button>
        @if($coutTotalMaint > 0)
        <span>Coût des entretiens<strong>{{ number_format($coutTotalMaint, 0, ',', ' ') }} F</strong></span>
        <span>Interventions facturées<strong>{{ $nbInterv }}</strong></span>
        @endif
    </div>
    @if($aPlanifier->isNotEmpty())
    <div class="m-planifier" id="m-planifier" hidden>
        @foreach($aPlanifier as $ech)
        <span><strong>{{ $ech['vehicule']->immatriculation }}</strong>{{ $ech['type_label'] ? ' · ' . $ech['type_label'] : '' }}<em>{{ $ech['derniere'] ? 'dernière le ' . $ech['derniere']->format('d/m/Y') : 'aucun entretien enregistré' }}</em>
            @if(!$estDG)<button type="button" class="lien-b" onclick="planifierMaint({{ $ech['vehicule']->id }}, '{{ $ech['type'] }}', '{{ $ech['derniere']?->format('Y-m-d') }}')">Planifier</button>@endif</span>
        @endforeach
    </div>
    @endif

    @include('parc._filtre', ['cible' => 'tbl-maint', 'champs' => [
        'vehicule' => true,
        'type' => ['Tous les types', $typesMaintenance->pluck('libelle', 'code')->all()],
        'statut' => ['Toutes les alertes', ['en_retard' => 'En retard', 'proche' => 'Proche', 'ok' => 'À jour', 'fait' => 'Réalisée']],
        'recherche' => 'Observations, prestataire…']])

    <table id="tbl-maint">
    <thead><tr><th>Véhicule</th><th>Type</th><th>Statut</th><th>Dernière réalisation</th><th>Échéance prévue</th><th>Jours</th><th>Alerte</th><th>Coût</th><th>Observations</th><th></th></tr></thead>
    <tbody>
    @forelse($maintenances as $m)
    @php $al = $m->alerte(); $jr = $m->joursRestants(); $estReal = $m->estRealisee(); @endphp
    <tr data-ligne class="apx-ligne-clic" data-apercu="maintenance-{{ $m->id }}" onclick="if(!event.target.closest('button,a,form'))ouvrirApercu('maintenance', {{ $m->id }})" data-date="{{ ($estReal ? $m->date_realisation : $m->prochaine_echeance)?->format('Y-m-d') }}" data-vehicule="{{ $m->vehicule_id }}" data-type="{{ $m->type_echeance }}" data-statut="{{ $estReal ? 'fait' : $al }}" data-montant="{{ (int) $m->cout }}">
        <td><strong>{{ $m->vehicule->immatriculation ?? '?' }}</strong></td>
        <td>{{ $m->typeLabel() }}</td>
        <td><span class="pill {{ $estReal ? 'p-ok' : 'p-warn' }}">{{ $m->statutLabel() }}</span></td>
        {{-- Réalisée : date effective ; planifiée : date de la réalisation précédente --}}
        <td>{{ ($estReal ? ($m->date_realisation ?? $m->derniere_realisation) : $m->derniere_realisation)?->format('d/m/Y') ?? '—' }}@if($estReal)<span style="display:block;font-size:10.5px;color:var(--ok)">réalisée</span>@endif</td>
        <td>{{ $m->prochaine_echeance ? $m->prochaine_echeance->format('d/m/Y') : '—' }}</td>
        <td style="font-weight:600;color:{{ $estReal ? 'var(--ok)' : ($al === 'en_retard' ? 'var(--ko)' : ($al === 'proche' ? 'var(--warn)' : 'var(--ok)')) }}">{{ $estReal ? '—' : ($jr !== null ? $jr.'j' : '—') }}</td>
        <td>@if($estReal)<span class="pill p-ok">Fait</span>@else<span class="pill {{ $al === 'en_retard' ? 'p-ko' : ($al === 'proche' ? 'p-warn' : 'p-ok') }}">{{ $al === 'en_retard' ? 'En retard' : ($al === 'proche' ? 'Proche' : 'OK') }}</span>@endif</td>
        <td style="font-weight:600;color:var(--ko)">{{ $m->cout ? number_format($m->cout, 0, ',', ' ').' F' : '—' }}</td>
        <td style="max-width:150px">{{ Str::limit($m->observations, 40) }}</td>
        <td>
            <div class="act-row">
                <button class="act-btn info" title="Aperçu : détail, facture et photos" aria-label="Aperçu" onclick="event.stopPropagation();ouvrirApercu('maintenance', {{ $m->id }})">{!! $icEye !!}</button>
                @include('parc._doc_btn', ['t' => 'maintenance', 'id' => $m->id])
                @if(!$estReal && !$estDG)
                <button class="act-btn" title="Réaliser" onclick="realiserMaint({{ $m->id }})" style="color:var(--ok)">{!! $icWrench !!}</button>
                @elseif($estReal && !$estDG)
                <button class="act-btn" title="Modifier la facture" aria-label="Modifier la facture" onclick="event.stopPropagation();modifierFacture('maintenance', {{ $m->id }})">{!! $icFacture !!}</button>
                @endif
                @if(!$estDG)
                @if($avecLieu)<button class="act-btn lieu-act{{ $m->localisation?->estConfirmee() ? ' ok' : '' }}" title="{{ $m->localisation?->estConfirmee() ? 'Lieu confirmé sur le terrain : voir ou corriger' : 'Lieu : indiquer ou confirmer sur le terrain' }}" aria-label="Lieu" onclick="confirmerLieu('maintenance', {{ $m->id }})">{!! $icLieu !!}</button>@endif
                <button class="act-btn" title="Modifier" onclick="editMaint({{ $m->id }})">{!! $icEdit !!}</button>
                @if(auth()->user()->estAdmin())
                <form method="POST" action="{{ route('parc.maintenances.destroy', $m) }}" onsubmit="return demanderMotifSuppression(this,'cette maintenance')">@csrf @method('DELETE')
                    <input type="hidden" name="motif_suppression" class="motif-suppr-input">
                    <button class="act-btn del">{!! $icDel !!}</button>
                </form>
                @endif
                @endif
            </div>
        </td>
    </tr>
    @empty
    <tr><td colspan="9" class="empty-msg">Aucune échéance enregistrée.</td></tr>
    @endforelse
    </tbody>
    </table>
    </div>
</div>

{{-- ==================== TAB PÉNALITÉS ==================== --}}
<div class="tab-panel" id="tab-penal">
    @include('parc._reports', ['onglet' => 'penal'])
    <div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
        <h3>{!! $icAlert !!} Pénalités @if($kpi['penalites_non_payees']>0)<span class="pill p-ko">{{ $kpi['penalites_non_payees'] }} impayées</span>@endif</h3>
        @if(!$estDG)<button class="btn sm" onclick="document.getElementById('dlg-penal').showModal()">{!! $icPlus !!} Pénalité</button>@endif
    </div>
    @include('parc._filtre', ['cible' => 'tbl-penal', 'champs' => [
        'vehicule' => true, 'chauffeur' => true,
        'type' => ['Tous les types', $typesPenalite->pluck('libelle', 'code')->all()],
        'statut' => ['Tous les statuts', ['impayee' => 'Non soldées', 'non_payee' => 'Non payée', 'en_cours' => 'En cours', 'payee' => 'Payée', 'contestee' => 'Contestée']],
        'recherche' => 'Lieu, description…']])

    <table id="tbl-penal">
    <thead><tr><th>Véhicule</th><th>Date</th><th>Type</th><th>Chauffeur</th><th>Lieu</th><th>Montant</th><th>Payé</th><th>Solde</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    @forelse($penalites as $pen)
    @php $soldePen = $pen->soldeRestant(); @endphp
    <tr data-ligne data-date="{{ $pen->date_infraction->format('Y-m-d') }}" data-vehicule="{{ $pen->vehicule_id }}" data-chauffeur="{{ $pen->chauffeur }}" data-type="{{ $pen->type }}" data-statut="{{ $pen->statut }}{{ $pen->statut !== 'payee' ? '|impayee' : '' }}" data-montant="{{ (int) $pen->montant }}">
        <td><strong>{{ $pen->vehicule->immatriculation ?? '?' }}</strong></td>
        <td>{{ $pen->date_infraction->format('d/m/Y') }}</td>
        <td>{{ $pen->typeLabel() }}</td>
        <td>{{ $pen->chauffeur ?? '—' }}</td>
        <td>{{ Str::limit($pen->lieu, 30) ?? '—' }}</td>
        <td style="font-weight:600">{{ number_format($pen->montant, 0, ',', ' ') }}</td>
        <td style="color:var(--ok)">{{ number_format($pen->montant_paye ?? 0, 0, ',', ' ') }}</td>
        <td style="font-weight:700;color:{{ $soldePen > 0 ? 'var(--ko)' : 'var(--ok)' }}">{{ number_format($soldePen, 0, ',', ' ') }} F</td>
        <td><span class="pill {{ $pen->statut === 'payee' ? 'p-ok' : ($pen->statut === 'en_cours' ? 'p-warn' : ($pen->statut === 'contestee' ? 'p-warn' : 'p-ko')) }}">{{ $pen->statutLabel() }}</span></td>
        <td>
            <div class="act-row">
                @include('parc._doc_btn', ['t' => 'penalite', 'id' => $pen->id])
                @if($pen->statut !== 'payee' && !$estDG)
                <button class="act-btn" title="Enregistrer un paiement" onclick="ouvrirPaiementPenal({{ $pen->id }}, '{{ addslashes($pen->chauffeur ?? $pen->vehicule?->immatriculation ?? '-') }}', {{ $soldePen }}, '{{ $pen->date_infraction?->format('Y-m-d') }}')" style="color:var(--ok)">{!! $ic('<path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>',14) !!}</button>
                @endif
                @if($pen->description || $pen->observations)
                <button class="act-btn info" title="Détails" onclick="toggleDetail('penal-{{ $pen->id }}')">{!! $icEye !!}</button>
                @endif
                <button class="act-btn" title="Fiche" onclick="ficheVehicule({{ $pen->vehicule_id }})" style="color:var(--accent)"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/></svg></button>
                @if(!$estDG)
                @if($avecLieu)<button class="act-btn lieu-act{{ $pen->localisation?->estConfirmee() ? ' ok' : '' }}" title="{{ $pen->localisation?->estConfirmee() ? 'Lieu confirmé sur le terrain : voir ou corriger' : 'Lieu : indiquer ou confirmer sur le terrain' }}" aria-label="Lieu" onclick="confirmerLieu('penalite', {{ $pen->id }})">{!! $icLieu !!}</button>@endif
                <button class="act-btn" title="Modifier" onclick="editPenal({{ $pen->id }})">{!! $icEdit !!}</button>
                @if(auth()->user()->estAdmin())
                <form method="POST" action="{{ route('parc.penalites.destroy', $pen) }}" onsubmit="return demanderMotifSuppression(this,'cette pénalité')">@csrf @method('DELETE')
                    <input type="hidden" name="motif_suppression" class="motif-suppr-input">
                    <button class="act-btn del">{!! $icDel !!}</button>
                </form>
                @endif
                @endif
            </div>
        </td>
    </tr>
    {{-- Historique paiements --}}
    @if($pen->paiements->count())
    <tr><td colspan="11" style="padding:0">
        <div style="background:#f0fdf4;padding:6px 16px;font-size:11.5px">
            <strong style="color:var(--ok)">Paiements :</strong>
            @foreach($pen->paiements as $pp)
            <span style="margin-left:8px">{{ $pp->date_paiement->format('d/m') }} - {{ number_format($pp->montant, 0, ',', ' ') }} F ({{ $pp->mode_paiement ? ucfirst(str_replace('_',' ',$pp->mode_paiement)) : '—' }})@if($pp->source_paiement && $pp->source_paiement !== 'chauffeur') <span class="pill {{ $pp->source_paiement === 'pointage' ? 'p-cours' : 'p-gris' }}" style="font-size:9px">{{ ucfirst($pp->source_paiement) }}</span> @endif{{ $pp->recu_par ? ' par '.$pp->recu_par : '' }}</span>{{ !$loop->last ? ' |' : '' }}
            @endforeach
        </div>
    </td></tr>
    @endif
    @if($pen->description || $pen->observations)
    <tr class="detail-row" id="penal-{{ $pen->id }}" style="display:none"><td colspan="11"><div class="detail-content">
        @if($pen->description)<strong>Description :</strong> {{ $pen->description }}<br> @endif
        @if($pen->observations)<strong>Observations :</strong> {{ $pen->observations }} @endif
    </div></td></tr>
    @endif
    @empty
    <tr><td colspan="11" class="empty-msg">Aucune pénalité enregistrée.</td></tr>
    @endforelse
    </tbody>
    </table>
    </div>
</div>

{{-- ==================== TAB RECOUVREMENTS ==================== --}}
<div class="tab-panel" id="tab-recouv">
    @include('parc._reports', ['onglet' => 'recouv'])
    <div class="panneau liste">
<div class="panel-head">
        <h3><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M16 12h2"/></svg> Recouvrements en cours</h3>
    </div>


    @php $recActifs = ($recouvrements ?? collect())->where('statut', 'actif'); @endphp

    @if($recActifs->count() > 0)
    {{-- KPIs recouvrements --}}
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px">
        <div class="kpi"><div class="lbl">Créances actives</div><div class="val" style="color:var(--ko)">{{ $recActifs->count() }}</div></div>
        <div class="kpi"><div class="lbl">Total à recouvrer</div><div class="val" style="color:var(--ko)">{{ number_format($recActifs->sum('solde'), 0, ',', ' ') }} F</div></div>
        <div class="kpi"><div class="lbl">Déjà recouvré</div><div class="val" style="color:var(--ok)">{{ number_format($recActifs->sum('montant_recouvre'), 0, ',', ' ') }} F</div></div>
    </div>

    @include('parc._filtre', ['cible' => 'tbl-recouv', 'champs' => [
        'vehicule' => true, 'chauffeur' => true,
        'type' => ['Tous les types', ['recette' => 'Recette', 'penalite' => 'Pénalité']],
        'recherche' => 'Rechercher…']])
    <div style="overflow-x:auto">
    <table id="tbl-recouv">
    <thead><tr><th>Date</th><th>Type</th><th>Chauffeur</th><th>Véhicule</th><th>Objectif</th><th>Versé</th><th>Déficit</th><th>Recouvré</th><th>Solde</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    @foreach($recActifs as $rc)
    <tr data-ligne data-date="{{ $rc->date_recette->format('Y-m-d') }}" data-vehicule="{{ $rc->vehicule_id }}" data-chauffeur="{{ $rc->chauffeur_nom }}" data-type="{{ $rc->type_recouvrement ?? 'recette' }}" data-montant="{{ (int) $rc->solde }}">
        <td>{{ $rc->date_recette->format('d/m/Y') }}</td>
        <td><span class="pill {{ ($rc->type_recouvrement ?? 'recette') === 'penalite' ? 'p-ko' : 'p-cours' }}" style="font-size:10px">{{ ($rc->type_recouvrement ?? 'recette') === 'penalite' ? 'Pénalité' : 'Recette' }}</span></td>
        <td><strong>{{ $rc->chauffeur_nom ?? '—' }}</strong></td>
        <td>{{ $rc->vehicule?->immatriculation ?? '—' }}</td>
        <td>{{ number_format($rc->objectif, 0, ',', ' ') }}</td>
        <td>{{ number_format($rc->montant_verse, 0, ',', ' ') }}@if($rc->motif && ($rc->type_recouvrement ?? 'recette') === 'recette')<span style="display:block;font-size:11px;color:var(--gris)">{{ \App\Models\TypeParc::libelleMotif($rc->motif) }}</span>@endif</td>
        <td style="color:var(--ko);font-weight:600">{{ number_format($rc->deficit, 0, ',', ' ') }}</td>
        <td style="color:var(--ok)">{{ number_format($rc->montant_recouvre, 0, ',', ' ') }}</td>
        <td style="font-weight:700;color:{{ $rc->solde > 0 ? 'var(--ko)' : 'var(--ok)' }}">{{ number_format($rc->solde, 0, ',', ' ') }} F</td>
        <td><span class="pill p-ko">Actif</span></td>
        <td>
            <div class="act-row">
                @include('parc._doc_btn', ['t' => 'recouvrement', 'id' => $rc->id])
                @if(!$estDG)
                <button type="button" class="act-btn rc-encaisser" title="Encaisser un versement du chauffeur" aria-label="Encaisser" onclick="ouvrirVersement({{ $rc->id }}, @js($rc->chauffeur_nom), {{ $rc->solde }}, '{{ $rc->date_recette ? \Carbon\Carbon::parse($rc->date_recette)->format('Y-m-d') : '' }}')">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>
                </button>
                <button type="button" class="act-btn rc-lever" title="Lever le recouvrement sans encaisser le reste (motif obligatoire)" aria-label="Lever" onclick="leverRecouvrement({{ $rc->id }}, @js($rc->chauffeur_nom), {{ (int) $rc->solde }})">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                </button>
                @endif
                @if($rc->montant_recouvre == 0 && auth()->user()->estAdmin())
                <form method="POST" action="{{ route('parc.recouvrements.annuler', $rc) }}" onsubmit="return demanderMotifAnnulation(this)">@csrf @method('PATCH')
                    <input type="hidden" name="motif_annulation" class="motif-annul-input">
                    <button class="act-btn del" title="Annuler">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </form>
                @endif
            </div>
        </td>
    </tr>
    {{-- Versements existants --}}
    @if($rc->versements->count())
    <tr><td colspan="11" style="padding:0">
        <div style="background:#f0fdf4;padding:6px 16px;font-size:11.5px">
            <strong style="color:var(--ok)">Versements :</strong>
            @foreach($rc->versements as $vs)
            <span style="margin-left:8px">{{ $vs->date_versement->format('d/m') }} - {{ number_format($vs->montant, 0, ',', ' ') }} F ({{ $vs->mode_paiement ? ucfirst(str_replace('_',' ',$vs->mode_paiement)) : '—' }})@if(($vs->source_paiement ?? 'chauffeur') === 'entreprise') <span class="pill p-cours" style="font-size:9px">Entreprise</span>@endif</span>{{ !$loop->last ? ' |' : '' }}
            @endforeach
        </div>
    </td></tr>
    @endif
    @endforeach
    </tbody>
    </table>
    </div>
    @else
    <div class="empty-msg" style="text-align:center;padding:30px 0">Aucun recouvrement actif.</div>
    @endif

    {{-- Recouvrements soldés --}}
    @php $recSoldes = ($recouvrements ?? collect())->whereIn('statut', ['solde', 'annule', 'leve']); @endphp
    @if($recSoldes->count() > 0)
    <details style="margin-top:16px">
        <summary style="cursor:pointer;font-size:13px;font-weight:700;color:var(--bleu);padding:6px 0">Historique soldés, levés, annulés ({{ $recSoldes->count() }})</summary>
        <div style="margin-top:8px">
        @include('parc._filtre', ['cible' => 'tbl-recouv-soldes', 'champs' => [
            'chauffeur' => true,
            'statut' => ['Tous', ['solde' => 'Soldé', 'leve' => 'Levé', 'annule' => 'Annulé']]]])
        </div>
        <div style="overflow-x:auto">
        <table id="tbl-recouv-soldes">
        <thead><tr><th>Date</th><th>Chauffeur</th><th>Déficit</th><th>Recouvré</th><th>Statut</th>@if(auth()->user()->estAdmin())<th></th> @endif</tr></thead>
        <tbody>
        @foreach($recSoldes as $rs)
        <tr style="opacity:.7" data-ligne data-date="{{ $rs->date_recette->format('Y-m-d') }}" data-chauffeur="{{ $rs->chauffeur_nom }}" data-statut="{{ $rs->statut }}" data-montant="{{ (int) $rs->montant_recouvre }}">
            <td>{{ $rs->date_recette->format('d/m/Y') }}</td>
            <td>{{ $rs->chauffeur_nom ?? '—' }}</td>
            <td>{{ number_format($rs->deficit, 0, ',', ' ') }}</td>
            <td>{{ number_format($rs->montant_recouvre, 0, ',', ' ') }}</td>
            <td><span class="pill {{ $rs->statut === 'solde' ? 'p-ok' : ($rs->statut === 'leve' ? 'p-cours' : 'p-gris') }}" @if($rs->motif_annulation) title="{{ $rs->motif_annulation }}{{ $rs->annule_par ? ' - ' . $rs->annule_par : '' }}{{ $rs->annule_le ? ', le ' . \Carbon\Carbon::parse($rs->annule_le)->format('d/m/Y') : '' }}" @endif>{{ ['solde' => 'Soldé', 'leve' => 'Levé', 'annule' => 'Annulé'][$rs->statut] ?? ucfirst($rs->statut) }}</span>@if($rs->statut === 'leve')<span style="display:block;font-size:11px;color:var(--gris)">{{ \Illuminate\Support\Str::limit($rs->motif_annulation, 60) }} · reste {{ number_format($rs->solde, 0, ',', ' ') }} F</span>@endif</td>
            @if(auth()->user()->estAdmin())
            <td>
                <form method="POST" action="{{ route('parc.recouvrements.destroy', $rs) }}" onsubmit="return demanderMotifSuppression(this)">@csrf @method('DELETE')
                    <input type="hidden" name="motif_suppression" class="motif-suppr-input">
                    <button class="act-btn del" title="Supprimer">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>
                    </button>
                </form>
            </td>
            @endif
        </tr>
        @endforeach
        </tbody>
        </table>
        </div>
    </details>
    @endif
    </div>

    {{-- Dialog versement --}}
    <dialog id="dlg-lever" style="width:90vw;max-width:440px">
    <h3>Lever le recouvrement</h3>
    <p id="lv-info" style="font-size:12.5px;color:#475569;margin:-6px 0 8px"></p>
    <form method="POST" id="form-lever" action="">@csrf @method('PATCH')
        <label>Motif <span class="req">*</span></label>
        <select name="motif" required>
            <option value="">Choisir…</option>
            <option>Remise accordée par la direction</option>
            <option>Créance irrécouvrable</option>
            <option>Erreur de saisie de la recette</option>
            <option>Compensation (prime, avance, autre règlement)</option>
            <option>Départ du chauffeur</option>
            <option>Autre</option>
        </select>
        <label>Précision <span style="font-weight:400">(obligatoire pour « Autre »)</span></label>
        <textarea name="precision" rows="2" maxlength="400" placeholder="Décision, référence, circonstances…"></textarea>
        <p style="font-size:11.5px;color:var(--gris);margin:8px 0 0">Aucun montant à saisir : le reste dû est abandonné et le recouvrement passe à l'historique (statut « Levé »).</p>
        <div style="display:flex;gap:10px;margin-top:14px;justify-content:flex-end">
            <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn">Lever le recouvrement</button>
        </div>
    </form>
</dialog>
<dialog id="dlg-versement" style="width:90vw;max-width:440px;border:none;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,.15)">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <h3 id="dlg-vers-titre" style="font-size:15px;font-weight:700;color:var(--bleu);margin:0">Versement</h3>
            <button onclick="this.closest('dialog').close()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gris)">&times;</button>
        </div>
        <form method="POST" id="form-versement">
            @csrf
            <div style="display:grid;gap:12px">
                <div>
                    <label>Montant (F)</label>
                    <input type="number" name="montant" id="vs-montant" required min="1" placeholder="Montant du versement">
                    <div id="vs-solde-info" style="font-size:11px;color:var(--gris);margin-top:2px"></div>
                </div>
                <div>
                    <label>Date versement</label>
                    <input type="date" name="date_versement" id="vs-date" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-row" style="grid-template-columns:1fr 1fr">
                    <div>
                        <label>Payeur <span class="req">*</span></label>
                        <select data-pastilles name="source_paiement" id="vs-source" required>
                            <option value="">— Payeur —</option>
                            <option value="chauffeur">Chauffeur</option>
                            <option value="entreprise">Entreprise</option>
                        </select>
                    </div>
                    <div>
                        <label>Mode de paiement <span class="req">*</span></label>
                        <select data-pastilles name="mode_paiement" required>
                            <option value="">— Mode —</option>
                            <option value="especes">Espèces</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="cheque">Chèque</option>
                            <option value="virement">Virement</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                </div>
                <div id="vs-entreprise-info" style="display:none;background:#dbeafe;border:1px solid #93c5fd;border-radius:8px;padding:8px 12px;font-size:11.5px;color:var(--accent)">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    Ce versement sera automatiquement enregistré en dépense entreprise.
                </div>
                <div>
                    <label>Observations</label>
                    <textarea name="observations" rows="2" placeholder="Notes..."></textarea>
                </div>
                <button type="submit" class="btn">Enregistrer le versement</button>
            </div>
        </form>
    </dialog>

    </dialog>
</div>

{{-- ==================== TAB CHAUFFEURS ==================== --}}
<div class="tab-panel" id="tab-chauffeurs">
    <div class="apx-zone" id="apx-chauffeurs" data-apx-zone hidden>
        <div class="apx-zone-tete"><span>Aperçu</span><button type="button" onclick="fermerApercu(this)" aria-label="Fermer l'aperçu">&times;</button></div>
        <div class="apx-corps"></div>
    </div>
    <div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
        <h3>{!! $icUser !!} Chauffeurs <span class="pill p-cours">{{ $chauffeurs->count() }}</span></h3>
        @if(!$estDG)<button class="btn sm" onclick="document.getElementById('dlg-chauffeur').showModal()">{!! $icPlus !!} Chauffeur</button>@endif
    </div>
    <div class="filtre-bar" id="filtre-chauffeurs">
        <select id="fc-statut" onchange="filtrerChauffeurs()">
            <option value="">Tous les statuts</option>
            <option value="actif">Actif</option>
            <option value="inactif">Inactif</option>
        </select>
        <select id="fc-vehicule" onchange="filtrerChauffeurs()">
            <option value="">Tous les véhicules</option>
            <option value="affecte">Affecté</option>
            <option value="non_affecte">Non affecté</option>
        </select>
        <input type="text" id="fc-search" placeholder="Rechercher un chauffeur..." onkeyup="filtrerChauffeurs()" style="min-width:180px">
    </div>

    <table id="tbl-chauffeurs">
    <thead><tr><th>Nom complet</th><th>N° Permis</th><th>Téléphone</th><th>Véhicule(s)</th><th>Rôle</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    @forelse($chauffeurs as $ch)
    @php
        $affectations = $ch->vehicules->where('pivot.actif', true);
    @endphp
    <tr class="apx-ligne-clic" data-apercu="chauffeur-{{ $ch->id }}" onclick="if(!event.target.closest('button,a,form'))ouvrirApercu('chauffeur', {{ $ch->id }})" data-statut="{{ $ch->statut }}" data-affecte="{{ $affectations->count() > 0 ? '1' : '0' }}" data-nom="{{ strtolower($ch->nomComplet()) }}">
        @php $chDernier = $ch->statut === 'inactif' && $ch->relationLoaded('historiqueStatuts') ? $ch->dernierStatut() : null; @endphp
        <td><strong>{{ $ch->nomComplet() }}</strong>@if($chDernier)<small class="ch-fin">{{ $chDernier->motifLabel() ?? 'Inactif' }} · {{ $chDernier->date_effet->format('d/m/Y') }}{{ $chDernier->vehicule ? ' · ' . $chDernier->vehicule->immatriculation : '' }}</small>@endif</td>
        <td>{{ $ch->numero_permis ?? '—' }}</td>
        <td>{{ $ch->telephone ?? '—' }}</td>
        <td>@if($affectations->isEmpty()) - @else @foreach($affectations as $aff)<span style="display:inline-flex;align-items:center;gap:3px;margin-right:6px">{{ $aff->immatriculation }}@if(!auth()->user()->aRole('direction'))<form method="POST" action="{{ route('parc.chauffeurs.detacher', [$aff, $ch]) }}" style="display:inline" onsubmit="return demanderMotifSuppression(this,'ce détachement')">@csrf @method('DELETE')<input type="hidden" name="motif_suppression" class="motif-suppr-input"><button class="act-btn del" title="Détacher" style="padding:1px 3px"><svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></form>@endif</span>@endforeach @endif</td>
        <td>{{ $affectations->map(fn($v) => ucfirst($v->pivot->role))->join(', ') ?: '—' }}</td>
        <td><span class="pill {{ $ch->statut === 'actif' ? 'p-ok' : 'p-gris' }}" @if($chDernier) title="{{ ($chDernier->motifLabel() ?? 'Inactif') . ' le ' . $chDernier->date_effet->format('d/m/Y') . ($chDernier->motif ? ' — ' . $chDernier->motif : '') }}" @endif>{{ ucfirst($ch->statut) }}</span></td>
        <td>
            <div class="act-row">
                <button class="act-btn info" title="Aperçu : informations et documents" aria-label="Aperçu" onclick="event.stopPropagation();ouvrirApercu('chauffeur', {{ $ch->id }})">{!! $icEye !!}</button>
                @include('parc._doc_btn', ['t' => 'chauffeur', 'id' => $ch->id])
                @if(!$estDG)
                <button class="act-btn" title="Affecter à un véhicule" aria-label="Affecter à un véhicule" onclick="affecterChauffeur({{ $ch->id }})">{!! $icCar !!}</button>
                <button class="act-btn" title="Modifier" aria-label="Modifier" onclick="editChauffeur({{ $ch->id }})">{!! $icEdit !!}</button>
                <button class="act-btn" title="{{ $ch->statut === 'actif' ? 'Fin d’activité : contrat résilié, démission, cessation…' : 'Remettre en activité' }}" aria-label="Changer le statut" onclick="event.stopPropagation();changerStatutChauffeur({{ $ch->id }})">{!! $icStatutV !!}</button>
                @endif
                @if(auth()->user()->estAdmin())
                <form method="POST" action="{{ route('parc.chauffeurs.destroy', $ch) }}" onsubmit="return demanderMotifSuppression(this,'ce chauffeur')">@csrf @method('DELETE')
                    <input type="hidden" name="motif_suppression" class="motif-suppr-input">
                    <button class="act-btn del">{!! $icDel !!}</button>
                </form>
                @endif
            </div>
        </td>
    </tr>
    @empty
    <tr><td colspan="7" class="empty-msg">Aucun chauffeur enregistré.</td></tr>
    @endforelse
    </tbody>
    </table>
    </div>
</div>

{{-- ==================== DIALOGS ==================== --}}

{{-- Dialog Historique recettes --}}
<dialog id="dlg-histo-recettes" style="width:95vw;max-width:1000px;border:none;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,.15)">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
        <h3 style="font-size:15px;font-weight:700;color:var(--bleu);margin:0">Historique des recettes</h3>
        <button onclick="this.closest('dialog').close()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gris)">&times;</button>
    </div>
    @include('parc._filtre', ['cible' => 'tbl-histo-recettes', 'champs' => [
        'vehicule' => true, 'chauffeur' => true,
        'statut' => ['Tous les résultats', ['atteint' => 'Objectif atteint', 'non_atteint' => 'Objectif non atteint', 'absence' => "Avec motif d'absence"]],
        'recherche' => 'Rechercher…']])
    <div style="overflow-x:auto;max-height:60vh;overflow-y:auto">
    <table id="tbl-histo-recettes">
    <thead><tr><th>Date</th><th>Chauffeur</th><th>Véhicule</th><th>Recette</th><th>Objectif</th><th>Écart</th><th>Mode</th><th>Motif</th><th></th></tr></thead>
    <tbody id="histo-tbody">
    @forelse($recettes as $rec)
    <tr data-ligne data-date="{{ $rec->date->format('Y-m-d') }}" data-vehicule="{{ $rec->vehicule_id }}" data-chauffeur="{{ $rec->chauffeur }}" data-statut="{{ $rec->ecart >= 0 ? 'atteint' : 'non_atteint' }}{{ $rec->motif_absence ? '|absence' : '' }}" data-montant="{{ (int) $rec->recette }}">
        <td>{{ $rec->date->format('d/m/Y') }}</td>
        <td><strong>{{ $rec->chauffeur ?? '—' }}</strong></td>
        <td>{{ $rec->vehicule->immatriculation ?? '?' }}</td>
        <td style="font-weight:600">{{ number_format($rec->recette, 0, ',', ' ') }}</td>
        <td>{{ number_format($rec->objectif, 0, ',', ' ') }}</td>
        <td style="color:{{ $rec->ecart >= 0 ? 'var(--ok)' : 'var(--ko)' }};font-weight:600">{{ ($rec->ecart >= 0 ? '+' : '') . number_format($rec->ecart, 0, ',', ' ') }}</td>
        <td>{{ $rec->mode_remise ? ucfirst(str_replace('_', ' ', $rec->mode_remise)) : '—' }}</td>
        <td>@if($rec->motif_absence)<span class="pill p-warn">{{ \App\Models\TypeParc::libelleMotif($rec->motif_absence) }}</span>@else - @endif</td>
        <td>
            <div class="act-row">
                @include('parc._doc_btn', ['t' => 'recette', 'id' => $rec->id])
                @if(auth()->user()->estAdmin())
                <button type="button" class="act-btn edit-icon-btn" title="Modifier cette recette" onclick="editRecette({{ $rec->id }})">{!! $icEdit !!}</button>
                @endif
                @if(auth()->user()->estAdmin())
                <form method="POST" action="{{ route('parc.recettes.destroy', $rec) }}" onsubmit="return demanderMotifSuppression(this,'cette recette')">@csrf @method('DELETE')
                    <input type="hidden" name="motif_suppression" class="motif-suppr-input">
                    <button class="act-btn del">{!! $icDel !!}</button>
                </form>
                @endif
            </div>
        </td>
    </tr>
    @empty
    <tr><td colspan="9" class="empty-msg">Aucune recette enregistrée.</td></tr>
    @endforelse
    </tbody>
    </table>
    </div>
</dialog>

{{-- Dialog paiement pénalité --}}
<dialog id="dlg-paie-penal" style="width:90vw;max-width:440px;border:none;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,.15)">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
        <h3 id="dlg-pp-titre" style="font-size:15px;font-weight:700;color:var(--bleu);margin:0">Paiement pénalité</h3>
        <button onclick="this.closest('dialog').close()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gris)">&times;</button>
    </div>
    <form method="POST" id="form-paie-penal">
        @csrf
        <div style="display:grid;gap:12px">
            <div>
                <label>Montant (F)</label>
                <input type="number" name="montant" id="pp-montant" required min="1" placeholder="Montant du paiement">
                <div id="pp-solde-info" style="font-size:11px;color:var(--gris);margin-top:2px"></div>
            </div>
            <div>
                <label>Date paiement</label>
                <input type="date" name="date_paiement" id="pp-date" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="form-row" style="grid-template-columns:1fr 1fr">
                <div>
                    <label>Source du paiement <span class="req">*</span></label>
                    <select data-pastilles name="source_paiement" id="pp-source" required onchange="toggleFinancementPenal(this.value)">
                        <option value="">— Source —</option>
                        <option value="pointage">Pointage</option>
                        <option value="chauffeur">Chauffeur</option>
                        <option value="entreprise">Entreprise</option>
                    </select>
                </div>
                <div>
                    <label>Mode de paiement <span class="req">*</span></label>
                    <select data-pastilles name="mode_paiement" required>
                        <option value="">— Mode —</option>
                        <option value="especes">Espèces</option>
                        <option value="mobile_money">Mobile Money</option>
                        <option value="cheque">Chèque</option>
                        <option value="virement">Virement</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
            </div>
            <div id="pp-financement-wrap" style="display:none">
                <label>Financement <span class="req">*</span></label>
                <select name="source_financement" onchange="toggleEmpruntFields(this)">
                    <option value="entreprise">Fonds propres</option>
                    <option value="emprunt">Emprunt</option>
                </select>
            </div>
            <div class="emprunt-fields" style="display:none">
                <label>Prêteur</label>
                <input type="text" name="preteur" maxlength="150" placeholder="Nom du prêteur">
            </div>
            <div>
                <label>Observations</label>
                <textarea name="observations" rows="2" placeholder="Notes..."></textarea>
            </div>
            <button type="submit" class="btn">Enregistrer le paiement</button>
        </div>
    </form>
</dialog>

{{-- Dialog Véhicule --}}
<dialog id="dlg-vehicule">
<h3 id="dlg-vehicule-titre">{!! $icCar !!} Nouveau véhicule</h3>
<form id="form-vehicule" method="POST" action="{{ route('parc.vehicules.store') }}">
    @csrf <div id="vehicule-method"></div>
    <div class="dlg-section">Identification</div>
    <div class="form-row3">
        <div><label>Immatriculation <span class="req">*</span></label><input name="immatriculation" id="v-immat" required></div>
        <div><label>Catégorie <span class="req">*</span></label>
            <select data-pastilles name="categorie" id="v-cat"><option value="taxi">Taxi</option><option value="vtc">VTC</option></select>
        </div>
        <div id="v-statut-bloc"><label>Statut à l’entrée <span class="req">*</span></label>
            <select data-pastilles name="statut" id="v-statut"><option value="en_service">En service</option><option value="immobilise">Immobilisé / hors service temporaire</option><option value="reforme">Hors service définitif</option></select>
        </div>
        <div id="v-statut-info" hidden><label>Statut</label>
            <div class="vs-info"><span id="v-statut-pill" class="pill"></span> <button type="button" class="lien-btn" onclick="var id=this.dataset.id;this.closest('dialog').close();changerStatutVehicule(id)" id="v-statut-lien">Changer…</button></div>
        </div>
    </div>
    <div class="form-row">
        <div><label>Marque</label><input name="marque" id="v-marque" list="dl-marques" autocomplete="off"></div>
        <div><label>Modèle</label><input name="modele" id="v-modele"></div>
    </div>
    <div class="dlg-section">Chauffeurs affectés</div>
    <input type="hidden" name="chauffeur_affecte" id="v-chauff" value="">
    <div id="v-chauffeurs-list"></div>
    <button type="button" class="btn sm sec" onclick="ajouterChauffeurRow()" style="margin-top:6px">{!! $icPlus !!} Ajouter un chauffeur</button>

    <div class="dlg-section">Exploitation</div>
    <div class="form-row3">
        <div><label>Kilométrage</label><input type="number" name="kilometrage" id="v-km" min="0"></div>
        <div><label>Mise en service</label><input type="date" name="date_mise_en_service" id="v-dms"></div>
        <div><label>Objectif recette (FCFA)</label><input type="number" name="objectif_recette" id="v-obj" min="0" placeholder="Vide = paramètre global"></div>
    </div>
    <div><label>Observations</label><textarea name="observations" id="v-obs" rows="2"></textarea></div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer</button>
    </div>
</form>
</dialog>

{{-- Changement de statut d'un véhicule --}}
@if(!$estDG)
<dialog id="dlg-statut-vehicule" style="max-width:560px">
<h3 id="dlg-statut-vehicule-titre">{!! $icStatutV !!} Changer le statut</h3>
<form id="form-statut-vehicule" method="POST" action="">
    @csrf @method('PATCH')
    <p class="vs-actuel">Véhicule <strong id="vst-immat"></strong> · statut actuel <span id="vst-actuel" class="pill"></span></p>
    <div class="vs-choix">
        @foreach(\App\Models\Vehicule::STATUTS as $code => [$court, $long, $expl])
        <label class="vs-opt" data-code="{{ $code }}">
            <input type="radio" name="statut" value="{{ $code }}" required onchange="vsMaj()">
            <span class="vs-point {{ ['en_service' => 'p-ok', 'immobilise' => 'p-warn', 'reforme' => 'p-ko'][$code] }}"></span>
            <span><strong>{{ $long }}</strong><small>{{ $expl }}</small></span>
            <em class="vs-courant">statut actuel</em>
        </label>
        @endforeach
    </div>
    <div class="form-row">
        <div><label>Date d’effet <span class="req">*</span></label><input type="date" name="date_effet" id="vst-date" required max="{{ today()->addDays(30)->toDateString() }}"></div>
        <div id="vst-retour-bloc" hidden><label>Retour en service prévu</label><input type="date" name="retour_prevu" id="vst-retour"></div>
    </div>
    <div><label>Motif <span class="req" id="vst-motif-req">*</span></label>
        <textarea name="motif" id="vst-motif" rows="2" maxlength="500" placeholder="Ex. : panne moteur au garage, accident, saisie, vente, épave…"></textarea></div>
    <p class="vs-alerte" id="vst-alerte" hidden>Sortie définitive : le véhicule n’apparaîtra plus parmi les véhicules en service et ses chauffeurs affectés seront libérés<span id="vst-chauffs"></span>.</p>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn" id="vst-valider">Enregistrer le statut</button>
    </div>
</form>
</dialog>
@endif

{{-- Modifier la facture : panne (même clôturée) ou maintenance réalisée --}}
@if(!$estDG)
<dialog id="dlg-facture" style="max-width:680px">
<h3>{!! $icFacture !!} Modifier la facture</h3>
<form id="form-facture" method="POST" action="" onsubmit="return faValider()">
    @csrf @method('PUT')
    <div class="op-resume"><strong id="fa-objet"></strong> <span class="op-resume-sec" id="fa-sous"></span></div>
    <div class="form-row" id="fa-maint">
        <div><label>Prestataire <span class="req">*</span></label><input name="prestataire" id="fa-prest" maxlength="150"></div>
        <div><label>Date de réalisation <span class="req">*</span></label><input type="date" name="date_realisation" id="fa-date"></div>
    </div>
    <div class="dlg-section">Lignes de la facture</div>
    <div class="fac-ajout">
        <input type="text" id="fa-n-desig" placeholder="Désignation (pièce, main d'œuvre…)" style="flex:2" onkeydown="if(event.key==='Enter'){event.preventDefault();faAjouter()}">
        <input type="number" id="fa-n-qte" value="1" min="1" style="width:64px;text-align:center" title="Quantité">
        <input type="number" id="fa-n-pu" placeholder="P.U. (F)" min="0" style="width:104px;text-align:right" title="Prix unitaire" onkeydown="if(event.key==='Enter'){event.preventDefault();faAjouter()}">
        <button type="button" class="btn sm" onclick="faAjouter()" style="white-space:nowrap">+ Ajouter</button>
    </div>
    <table class="fa-table">
        <thead><tr><th>Désignation</th><th class="c">Qté</th><th class="d">P.U. (F)</th><th class="d">Montant</th><th></th></tr></thead>
        <tbody id="fa-body"></tbody>
        <tfoot><tr><td colspan="3" class="d">Total</td><td class="d"><span id="fa-total">0</span> F</td><td></td></tr>
        <tr class="fa-avant"><td colspan="3" class="d">Avant modification</td><td class="d"><span id="fa-avant">0</span> F</td><td></td></tr></tfoot>
    </table>
    <p class="fa-note" id="fa-emprunt" hidden>Intervention financée par emprunt : son montant suivra le nouveau total (jamais en dessous de ce qui est déjà remboursé).</p>
    <div><label>Motif de la modification</label><input name="motif" maxlength="300" placeholder="Ex. : facture définitive du garage, erreur de saisie, pièce ajoutée…"></div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer la facture</button>
    </div>
</form>
</dialog>
@endif

{{-- Statut d'un chauffeur : fin d'activité (contrat résilié, cessation…) ou retour en activité --}}
@if(!$estDG)
<dialog id="dlg-statut-chauffeur" style="max-width:560px">
<h3>{!! $icStatutV !!} <span id="cs-titre">Fin d’activité du chauffeur</span></h3>
<form id="form-statut-chauffeur" method="POST" action="">
    @csrf @method('PATCH')
    <input type="hidden" name="statut" id="cs-statut">
    <p class="vs-actuel">Chauffeur <strong id="cs-nom"></strong> · statut actuel <span id="cs-actuel" class="pill"></span></p>
    <div id="cs-fin">
        <label>Motif <span class="req">*</span></label>
        <select data-pastilles name="motif_type" id="cs-motif-type" onchange="csMaj()">
            @foreach(\App\Models\Chauffeur::MOTIFS_FIN as $code => $lib)<option value="{{ $code }}">{{ $lib }}</option>@endforeach
        </select>
        <div class="form-row">
            <div><label>Véhicule concerné</label><select name="vehicule_id" id="cs-vehic"></select></div>
            <div><label>Date d’effet <span class="req">*</span></label><input type="date" name="date_effet" id="cs-date" required max="{{ today()->addDays(30)->toDateString() }}"></div>
        </div>
    </div>
    <div id="cs-retour" style="display:none">
        <div class="form-row"><div><label>Date de reprise <span class="req">*</span></label><input type="date" id="cs-date2" max="{{ today()->addDays(30)->toDateString() }}"></div><div></div></div>
    </div>
    <div><label id="cs-motif-lib">Précisions</label><textarea name="motif" id="cs-motif" rows="2" maxlength="500" placeholder="Ex. : résiliation notifiée par courrier du…, véhicule restitué au propriétaire…"></textarea></div>
    <p class="vs-alerte" id="cs-alerte" hidden></p>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn" id="cs-valider">Enregistrer</button>
    </div>
</form>
</dialog>
@endif

{{-- Dialog Resume Recette --}}
<dialog id="dlg-resume-recette" style="max-width:420px;width:calc(100% - 32px);border-radius:14px;border:none;box-shadow:0 12px 40px rgba(0,0,0,.2);padding:0;overflow:hidden">
<div id="res-header" style="background:linear-gradient(135deg,var(--bleu),var(--accent));padding:16px 20px;color:#fff;text-align:center">
    <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#fff" stroke-width="2" style="margin-bottom:4px"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    <div style="font-size:16px;font-weight:700">Recette enregistree</div>
    <div id="res-header-sub" style="font-size:12px;opacity:.8;margin-top:2px"></div>
</div>
<div style="padding:18px 20px">
    {{-- Bloc montant principal --}}
    <div style="text-align:center;margin-bottom:14px">
        <div style="font-size:11px;color:var(--mute);text-transform:uppercase;letter-spacing:.5px">Montant verse</div>
        <div id="res-montant" style="font-size:28px;font-weight:700;color:var(--bleu);line-height:1.2"></div>
    </div>
    {{-- Grille details --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1px;background:var(--bord);border-radius:10px;overflow:hidden;border:1px solid var(--bord);margin-bottom:12px">
        <div style="background:var(--carte);padding:10px 12px;text-align:center">
            <div style="font-size:10px;color:var(--mute);text-transform:uppercase">Chauffeur</div>
            <div id="res-chauffeur" style="font-size:13px;font-weight:600;margin-top:2px"></div>
        </div>
        <div style="background:var(--carte);padding:10px 12px;text-align:center">
            <div style="font-size:10px;color:var(--mute);text-transform:uppercase">Vehicule</div>
            <div id="res-vehicule" style="font-size:13px;font-weight:600;margin-top:2px"></div>
        </div>
        <div style="background:var(--carte);padding:10px 12px;text-align:center">
            <div style="font-size:10px;color:var(--mute);text-transform:uppercase">Objectif</div>
            <div id="res-objectif" style="font-size:13px;font-weight:600;margin-top:2px"></div>
        </div>
        <div style="background:var(--carte);padding:10px 12px;text-align:center">
            <div style="font-size:10px;color:var(--mute);text-transform:uppercase">Ecart</div>
            <div id="res-ecart" style="font-size:13px;font-weight:700;margin-top:2px"></div>
        </div>
    </div>
    <div style="text-align:center;margin-bottom:6px">
        <span id="res-date" style="font-size:11px;color:var(--mute)"></span>
    </div>
    <div style="text-align:center;margin-bottom:10px" id="res-statut"></div>

</div>
<div style="padding:0 20px 16px;text-align:center">
    <button type="button" class="btn sec sm" onclick="this.closest('dialog').close()" style="border-radius:8px;padding:7px 24px">Fermer</button>
</div>
</dialog>

{{-- Dialog Déclaration panne --}}
<dialog id="dlg-panne">
<h3 id="dlg-panne-titre">{!! $icWrench !!} Déclarer une panne</h3>
<form id="form-panne" enctype="multipart/form-data" method="POST" action="{{ route('parc.pannes.store') }}">
    @csrf <div id="panne-method"></div>
    <input type="hidden" name="statut" id="p-statut" value="declaree">
    <input type="hidden" name="diagnostic" id="p-diag" value="">
    <input type="hidden" name="decision" id="p-deci" value="">
    <input type="hidden" name="cout_reel" id="p-cout" value="">
    <input type="hidden" name="date_debut_intervention" id="p-ddi" value="">
    <input type="hidden" name="date_cloture" id="p-dcl" value="">
    <div class="form-row3">
        <div><label>Véhicule <span class="req">*</span></label>
            <select name="vehicule_id" id="p-vehic" required>
                @foreach($vehicules as $v)<option value="{{ $v->id }}">{{ $v->immatriculation }} ({{ $v->categorieLabel() }})</option>@endforeach
            </select>
        </div>
        <div><label>Date déclaration</label><input type="date" name="date_declaration" id="p-date" value="{{ date('Y-m-d') }}"></div>
        <div><label>Urgence <span class="req">*</span></label>
            <select data-pastilles name="urgence" id="p-urg" required>
                <option value="faible">Faible</option><option value="moyenne" selected>Moyenne</option><option value="haute">Haute</option><option value="critique">Critique</option>
            </select>
        </div>
    </div>
    <div><label>Description <span class="req">*</span></label><textarea name="description" id="p-desc" required rows="3" placeholder="Décrivez le problème constaté"></textarea></div>
    @include('parc._lieu', ['mode' => 'declaration'])
    @include('parc._pieces', ['type' => 'panne', 'defaut' => 'photo'])
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Déclarer</button>
    </div>
</form>
</dialog>

{{-- Dialog Statuer panne --}}
<dialog id="dlg-statuer">
<h3 id="dlg-statuer-titre">{!! $icWrench !!} Statuer sur la panne</h3>
<form id="form-statuer" enctype="multipart/form-data" method="POST" action="">
    @csrf <input type="hidden" name="_method" value="PUT">
    <input type="hidden" name="vehicule_id" id="s-vehic">
    <input type="hidden" name="date_declaration" id="s-date">
    <input type="hidden" name="description" id="s-desc">
    <input type="hidden" name="urgence" id="s-urg">
    <div class="op-resume">
        <div><strong id="s-info-vehic"></strong> <span class="op-resume-sec">· déclarée le <span id="s-info-date"></span> · <span id="s-info-urg"></span></span></div>
        <div id="s-info-desc" class="op-resume-sec"></div>
    </div>

    <div class="dlg-section">Avancement</div>
    <div><label>Statut <span class="req">*</span></label>
        <select data-pastilles name="statut" id="s-statut" required>
            <option value="declaree">Déclarée</option><option value="en_diagnostic">En diagnostic</option><option value="en_intervention">En intervention</option><option value="cloturee">Clôturée</option>
        </select>
    </div>
    <div class="form-row">
        <div><label>Début de l'intervention</label><input type="date" name="date_debut_intervention" id="s-ddi"></div>
        <div><label>Date de clôture</label><input type="date" name="date_cloture" id="s-dcl"></div>
    </div>

    <div class="dlg-section">Diagnostic</div>
    <div><label>Résultat du diagnostic</label><textarea name="diagnostic" id="s-diag" rows="2" placeholder="Cause constatée, pièces concernées…"></textarea></div>
    <div><label>Décision</label>
        <select data-pastilles name="decision" id="s-deci" {!! $modalite('decision_panne') !!} data-pastille-ajout="+ Autre décision…">
            <option value="">— Choisir —</option>
            @forelse($decisionsPanne as $dp)<option value="{{ $dp->code }}">{{ $dp->libelle }}</option>
            @empty @foreach(['Réparer', 'Remplacer pièce', 'Sous-traitance', 'Réforme', 'Autre'] as $dp)<option value="{{ $dp }}">{{ $dp }}</option>@endforeach
            @endforelse
        </select>
    </div>

    @if(!$estDG)
    <div class="dlg-section">Facture de l'intervention</div>
    <input type="hidden" name="cout_reel" id="s-cout">
    <div id="s-lignes-wrap" style="margin-bottom:6px">
        <div class="fac-ajout">
            <input type="text" id="sl-desig" placeholder="Désignation (pièce, main d'œuvre…)" style="flex:2">
            <input type="number" id="sl-qte" placeholder="Qté" value="1" min="1" style="width:60px;text-align:center" title="Quantité">
            <input type="number" id="sl-pu" placeholder="P.U. (F)" min="0" style="width:96px;text-align:right" title="Prix unitaire">
            <button type="button" class="btn sm" onclick="ajouterLigneIntervention()" style="white-space:nowrap">+ Ajouter</button>
        </div>
        <table id="s-lignes-table" style="width:100%;border-collapse:collapse;font-size:12.5px">
            <thead><tr style="background:var(--fond);border-bottom:2px solid var(--bord)">
                <th style="text-align:left;padding:6px 8px">Désignation</th>
                <th style="text-align:center;padding:6px 4px;width:60px">Qté</th>
                <th style="text-align:right;padding:6px 4px;width:90px">P.U. (F)</th>
                <th style="text-align:right;padding:6px 4px;width:90px">Montant</th>
                <th style="width:60px;padding:6px 4px"></th>
            </tr></thead>
            <tbody id="s-lignes-body"></tbody>
            <tfoot><tr style="border-top:2px solid var(--accent)">
                <td colspan="3" style="text-align:right;padding:6px 8px;font-weight:700">Coût réel</td>
                <td style="text-align:right;padding:6px 4px;font-weight:700;white-space:nowrap"><span id="s-lignes-total">0</span> F</td>
                <td></td>
            </tr></tfoot>
        </table>
    </div>
    @else
    <div><label>Coût réel (FCFA)</label><input type="number" name="cout_reel" id="s-cout" min="0" readonly style="background:#f0f0f0;cursor:not-allowed" title="Calculé depuis la facture de l'intervention"></div>
    @endif

    <div class="dlg-section">Financement</div>
    <div id="s-financement-info" style="display:none;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:7px 12px;font-size:12px;color:#1e40af;margin-bottom:8px">Cette intervention est financée par un emprunt : son montant suit le total de la facture.</div>
    <div class="form-row" id="s-financement">
        <div><label>Source</label>
            <select name="source_financement" onchange="toggleEmpruntFields(this)">
                <option value="entreprise">Fonds propres</option>
                <option value="emprunt">Emprunt</option>
            </select>
        </div>
        <div class="emprunt-fields" style="display:none"><label>Prêteur <span class="req">*</span></label><input type="text" name="preteur" maxlength="150" placeholder="Nom du prêteur" data-requis-emprunt></div>
    </div>
    <div class="form-row emprunt-fields" style="display:none">
        <div><label>Remboursement prévu le <span class="req">*</span></label><input type="date" name="date_echeance_emprunt" data-requis-emprunt></div>
        <div><label>Modalités de remboursement</label><input type="text" name="modalites_emprunt" maxlength="500" placeholder="Ex. : 3 versements mensuels"></div>
    </div>
    <div class="emprunt-fields" style="display:none;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:7px 12px;font-size:12px;color:#1e40af;margin-top:6px">
        L'emprunt est créé pour le montant de la facture et devra être remboursé (onglet Emprunts).
    </div>

    @include('parc._lieu', ['mode' => 'confirmation'])
    @include('parc._pieces', ['type' => 'panne', 'defaut' => 'facture', 'photoRequise' => true])
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer</button>
    </div>
</form>
</dialog>

{{-- Dialog Recette --}}
<dialog id="dlg-recette">
<h3 id="dlg-recette-titre">{!! $icWallet !!} Nouvelle recette</h3>
<form id="form-recette" method="POST" action="{{ route('parc.recettes.store') }}" onsubmit="return validerFormRecette()">
    @csrf <div id="recette-method"></div>
    <div class="rec-err" id="r-erreur" role="alert" hidden></div>
    <div class="dlg-section">Versement</div>
    <div class="form-row3">
        <div><label>Date <span class="req">*</span></label><input type="date" name="date" id="r-date" value="{{ $dateJour }}" required max="{{ date('Y-m-d') }}" onchange="onRDateChange()">
            <div id="r-date-retro" style="display:none;margin-top:4px;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:600;background:#fef3c7;color:#92400e;border:1px solid #fde68a">Saisie retroactive</div>
        </div>
        <div><label>Véhicule <span class="req">*</span></label>
            <select name="vehicule_id" id="r-vehic" required onchange="onVehiculeChange()">
                @foreach($vehicules as $v)<option value="{{ $v->id }}">{{ $v->immatriculation }} ({{ $v->categorieLabel() }})</option> @endforeach
            </select>
        </div>
        <div><label>Chauffeur</label>
            <select name="chauffeur" id="r-chauff">
                <option value="">-- Chauffeur --</option>
            </select>
        </div>
    </div>
    <div class="form-row3">
        <div><label>Recette (FCFA) <span class="req">*</span></label><input type="number" name="recette" id="r-montant" min="0" required placeholder="Montant versé"></div>
        <div><label>Pointage (FCFA) <span class="req">*</span></label><input type="number" name="pointage" id="r-pointage" min="0" value="0" required></div>
        <div id="r-mode-wrap"><label>Mode de remise <span class="req">*</span></label>
            <select data-pastilles name="mode_remise" id="r-mode">
                <option value="">--</option><option value="especes">Espèces</option><option value="mobile_money">Mobile Money</option><option value="cheque">Chèque</option><option value="virement">Virement</option><option value="autre">Autre</option>
            </select>
        </div>
    </div>
    {{-- Indicateur écart temps réel --}}
    <div id="r-ecart-info" style="display:none;margin:4px 0 10px"></div>
    <div class="form-row">
        <div><label>Contrôlée par</label>
            <select name="controle_par" id="r-ctrl">
                <option value="">-- Choisir --</option>
                @foreach($collaborateurs as $u)<option value="{{ $u->name }}">{{ $u->name }}</option> @endforeach
            </select>
        </div>
    </div>
    <div id="motif-zone" style="display:none;margin-top:12px;padding-top:10px;border-top:1px dashed var(--bord)">
        <label id="motif-label">Motif</label>
        <select data-pastilles name="motif_absence" id="r-motif" style="margin-top:4px" {!! $modalite('motif_absence') !!}>
            <option value="">-- Choisir un motif --</option>
            @foreach($motifsAbsence as $ma)<option value="{{ $ma->code }}">{{ $ma->libelle }}</option> @endforeach
        </select>
        <div id="perspective-zone" style="margin-top:6px;display:none">
            <textarea name="perspective" id="r-perspective" rows="2" placeholder="Comment rattraper ce déficit ? (facultatif)"></textarea>
        </div>
    </div>
    <div id="validation-zone" style="display:none;margin-top:10px">
        <label>La justification du chauffeur est-elle valable ?</label>
        <div style="display:flex;gap:16px;align-items:center">
            <label style="display:flex;align-items:center;gap:4px;font-size:12px;cursor:pointer;white-space:nowrap">
                <input type="radio" name="justification_valable" value="0" checked> Non valable
            </label>
            <label style="display:flex;align-items:center;gap:4px;font-size:12px;cursor:pointer">
                <input type="radio" name="justification_valable" value="1"> Valable
            </label>
        </div>
        <div class="rec-suite" id="r-suite"></div>
    </div>
    <div><label>Observations</label><textarea name="observations" id="r-obs" rows="2"></textarea></div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn" id="r-btn-submit">Enregistrer</button>
    </div>
</form>
</dialog>

{{-- Dialog Maintenance --}}
<dialog id="dlg-maint">
<h3 id="dlg-maint-titre">{!! $icCalCheck !!} Nouvelle échéance</h3>
<form id="form-maint" enctype="multipart/form-data" method="POST" action="{{ route('parc.maintenances.store') }}">
    @csrf <div id="maint-method"></div>
    <div class="form-row">
        <div><label>Véhicule <span class="req">*</span></label>
            <select name="vehicule_id" id="m-vehic" required>
                @foreach($vehicules as $v)<option value="{{ $v->id }}">{{ $v->immatriculation }}</option>@endforeach
            </select>
        </div>
        <div><label>Type <span class="req">*</span></label>
            <select data-pastilles name="type_echeance" id="m-type" required onchange="calcProchaineEcheanceCreation()" {!! $modalite('maintenance') !!} data-modalite-intervalle>
                @foreach($typesMaintenance as $tm)<option value="{{ $tm->code }}">{{ $tm->libelle }}{{ $tm->intervalle_jours ? ' ('.$tm->intervalle_jours.'j)' : '' }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="form-row">
        <div><label>Dernière réalisation</label><input type="date" name="derniere_realisation" id="m-dr" onchange="calcProchaineEcheanceCreation()"></div>
        <div><label>Prochaine échéance</label><input type="date" name="prochaine_echeance" id="m-pe" onchange="this._manuallySet=true" onfocus="this._manuallySet=true"><small style="color:var(--gris);font-size:11px">Calculee automatiquement selon le type</small></div>
    </div>
    <div><label>Observations</label><textarea name="observations" id="m-obs" rows="2"></textarea></div>
    @include('parc._lieu', ['mode' => 'declaration'])
    @include('parc._pieces', ['type' => 'maintenance', 'defaut' => 'devis'])
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer</button>
    </div>
</form>
</dialog>

{{-- Dialog Réaliser maintenance --}}
<dialog id="dlg-realiser-maint">
<h3>{!! $icCalCheck !!} Réaliser la maintenance</h3>
<form id="form-realiser-maint" enctype="multipart/form-data" method="POST" action="" onsubmit="return validerRealisationMaint()">
    @csrf <input type="hidden" name="_method" value="PUT">
    <div class="op-resume">
        <div><strong id="rm-info-vehic"></strong> <span class="op-resume-sec">· <span id="rm-info-type"></span></span></div>
        <div id="rm-info-echeance" class="op-resume-sec"></div>
    </div>

    <div class="dlg-section">Réalisation</div>
    <input type="hidden" id="rm-type-code" value="">
    <div class="form-row3">
        <div><label>Date de réalisation <span class="req">*</span></label><input type="date" name="date_realisation" id="rm-date" value="{{ date('Y-m-d') }}" required onchange="calcProchaineEcheanceRealisation(document.getElementById('rm-type-code').value, this.value)"></div>
        <div><label>Prestataire <span class="req">*</span></label><input type="text" name="prestataire" id="rm-prest" maxlength="150" placeholder="Garage, mécanicien…" required></div>
        <div><label>Prochaine échéance</label><input type="date" name="prochaine_echeance_suivante" id="rm-pe-suivante" title="Calculée depuis la date de réalisation ; modifiable"></div>
    </div>
    <div><label>Observations</label><textarea name="observations" id="rm-obs" rows="2" placeholder="Détails de l'intervention"></textarea></div>

    <div class="dlg-section">Facture de maintenance <span class="req">*</span></div>
    <input type="hidden" id="rm-cout">
        <div class="fac-ajout">
            <input type="text" id="rml-desig" placeholder="Désignation (pièce, main d'œuvre…)" style="flex:2">
            <input type="number" id="rml-qte" placeholder="Qté" value="1" min="1" style="width:60px;text-align:center" title="Quantité">
            <input type="number" id="rml-pu" placeholder="P.U. (F)" min="1" style="width:96px;text-align:right" title="Prix unitaire">
            <button type="button" class="btn sm" onclick="ajouterLigneMaint()" style="white-space:nowrap">+ Ajouter</button>
        </div>
    <table style="width:100%;border-collapse:collapse;font-size:12.5px;margin-bottom:6px">
            <thead><tr style="background:var(--fond);border-bottom:2px solid var(--bord)">
                <th style="text-align:left;padding:6px 8px">Désignation</th>
                <th style="text-align:center;padding:6px 4px;width:60px">Qté</th>
                <th style="text-align:right;padding:6px 4px;width:90px">P.U. (F)</th>
                <th style="text-align:right;padding:6px 4px;width:90px">Montant</th>
                <th style="width:36px;padding:6px 4px"></th>
            </tr></thead>
        <tbody id="rm-lignes-body"></tbody>
        <tfoot><tr style="border-top:2px solid var(--accent)">
            <td colspan="3" style="text-align:right;padding:6px 8px;font-weight:700">Coût</td>
            <td style="text-align:right;padding:6px 4px;font-weight:700;white-space:nowrap"><span id="rm-lignes-total">0</span> F</td><td></td>
        </tr></tfoot>
    </table>

    <div class="dlg-section">Financement</div>
    <div class="form-row">
        <div><label>Source <span class="req">*</span></label>
            <select name="source_financement" onchange="toggleEmpruntFields(this)">
                <option value="entreprise">Fonds propres</option>
                <option value="emprunt">Emprunt</option>
            </select>
        </div>
        <div class="emprunt-fields" style="display:none"><label>Prêteur <span class="req">*</span></label><input type="text" name="preteur" maxlength="150" placeholder="Nom du prêteur" data-requis-emprunt></div>
    </div>
    <div class="form-row emprunt-fields" style="display:none">
        <div><label>Remboursement prévu le <span class="req">*</span></label><input type="date" name="date_echeance_emprunt" data-requis-emprunt></div>
        <div><label>Modalités de remboursement</label><input type="text" name="modalites_emprunt" maxlength="500" placeholder="Ex. : 3 versements mensuels"></div>
    </div>
    <div class="emprunt-fields" style="display:none;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:7px 12px;font-size:12px;color:#1e40af;margin-top:6px">
        L'emprunt est créé pour le montant de la facture et devra être remboursé (onglet Emprunts).
    </div>

    @include('parc._lieu', ['mode' => 'confirmation'])
    @include('parc._pieces', ['type' => 'maintenance', 'defaut' => 'facture', 'photoRequise' => true])
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Valider la réalisation</button>
    </div>
</form>
</dialog>

{{-- Dialog Déclaration pénalité --}}
<dialog id="dlg-penal">
<h3 id="dlg-penal-titre">{!! $icAlert !!} Déclarer une pénalité</h3>
<form id="form-penal" method="POST" action="{{ route('parc.penalites.store') }}">
    @csrf <div id="penal-method"></div>
    <input type="hidden" name="statut" id="pe-statut" value="non_payee">
    <input type="hidden" name="date_paiement" id="pe-dpay" value="">
    <div class="form-row3">
        <div><label>Véhicule <span class="req">*</span></label>
            <select name="vehicule_id" id="pe-vehic" required onchange="majChauffeurs(this.value,'pe-chauff')">
                @foreach($vehicules as $v)<option value="{{ $v->id }}">{{ $v->immatriculation }} ({{ $v->categorieLabel() }})</option>@endforeach
            </select>
        </div>
        <div><label>Date <span class="req">*</span></label><input type="date" name="date_infraction" id="pe-date" value="{{ date('Y-m-d') }}" required></div>
        <div><label>Type <span class="req">*</span></label>
            <select data-pastilles name="type" id="pe-type" required {!! $modalite('penalite') !!}>
                @foreach($typesPenalite as $tp)<option value="{{ $tp->code }}">{{ $tp->libelle }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="form-row3">
        <div><label>Chauffeur <span class="req">*</span></label>
            <select name="chauffeur" id="pe-chauff" required>
                <option value="">— Chauffeur —</option>
            </select>
        </div>
        <div><label>Montant (FCFA) <span class="req">*</span></label><input type="number" name="montant" id="pe-mont" min="0" required></div>
    </div>
    <div><label>Description <span class="req">*</span></label><textarea name="description" id="pe-desc" rows="2" placeholder="Décrivez l'infraction" required></textarea></div>
    @include('parc._lieu', ['mode' => 'declaration', 'requis' => true])
    <div><label>Observations</label><textarea name="observations" id="pe-obs" rows="2" placeholder="Observations complémentaires"></textarea></div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Déclarer</button>
    </div>
</form>
</dialog>

{{-- Lieu d'une opération, quel que soit son état (clôturée, réalisée, payée) : indiquer ou confirmer sur le terrain --}}
<dialog id="dlg-lieu">
<h3>{!! $icLieu !!} <span id="dlg-lieu-titre">Lieu de l'opération</span></h3>
<form id="form-lieu" method="POST" action="">
    @csrf <input type="hidden" name="_method" value="PUT">
    <input type="hidden" name="retour" id="lieu-retour">
    <p id="lieu-op" style="margin:0 0 4px;font-size:12.5px;color:var(--gris)"></p>
    @include('parc._lieu', ['mode' => 'confirmation'])
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer le lieu</button>
    </div>
</form>
</dialog>

{{-- Dialog Statuer pénalité --}}
<dialog id="dlg-statuer-penal">
<h3>{!! $icAlert !!} Statuer sur la pénalité</h3>
<form id="form-statuer-penal" method="POST" action="">
    @csrf <input type="hidden" name="_method" value="PUT">
    <input type="hidden" name="vehicule_id" id="sp-vehic">
    <input type="hidden" name="date_infraction" id="sp-date">
    <input type="hidden" name="type" id="sp-type">
    <input type="hidden" name="chauffeur" id="sp-chauff">
    <input type="hidden" name="lieu" id="sp-lieu">
    <input type="hidden" name="description" id="sp-desc">
    <input type="hidden" name="montant" id="sp-mont">
    <div style="background:#f8fafc;border:1px solid var(--bord);border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:12.5px;line-height:1.6">
        <strong id="sp-info-vehic"></strong> - <span id="sp-info-date"></span> - <span id="sp-info-type"></span><br>
        <span style="color:var(--gris)" id="sp-info-desc"></span><br>
        Montant : <strong id="sp-info-mont"></strong> FCFA
    </div>
    @include('parc._lieu', ['mode' => 'confirmation', 'requis' => true])
    <div class="dlg-section">Règlement</div>
    <div class="form-row3">
        <div><label>Statut <span class="req">*</span></label>
            <select data-pastilles name="statut" id="sp-statut" required>
                <option value="non_payee">Non payée</option><option value="en_cours">En cours</option><option value="payee">Payée</option><option value="contestee">Contestée</option>
            </select>
        </div>
        <div><label>Date paiement</label><input type="date" name="date_paiement" id="sp-dpay"></div>
        <div></div>
    </div>
    <div><label>Observations</label><textarea name="observations" id="sp-obs" rows="2"></textarea></div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer</button>
    </div>
</form>
</dialog>

{{-- Dialog Chauffeur --}}
<dialog id="dlg-chauffeur">
<h3 id="dlg-chauffeur-titre">{!! $icUser !!} Nouveau chauffeur</h3>
<form id="form-chauffeur" method="POST" action="{{ route('parc.chauffeurs.store') }}">
    @csrf <div id="chauffeur-method"></div>
    <div class="form-row">
        <div><label>Prénom <span class="req">*</span></label><input name="prenom" id="ch-prenom" required></div>
        <div><label>Nom <span class="req">*</span></label><input name="nom" id="ch-nom" required></div>
    </div>
    <div class="form-row">
        <div><label>N° Permis</label><input name="numero_permis" id="ch-permis"></div>
        <div><label>Téléphone</label><input name="telephone" id="ch-tel"></div>
    </div>
    <div class="form-row">
        <div id="ch-statut-bloc"><label>Statut à l’entrée</label>
            <select data-pastilles name="statut" id="ch-statut"><option value="actif">Actif</option><option value="inactif">Inactif</option></select>
        </div>
        <div id="ch-statut-info" style="display:none"><label>Statut</label>
            <div class="vs-info"><span id="ch-statut-pill" class="pill"></span> <button type="button" class="lien-btn" id="ch-statut-lien" onclick="var id=this.dataset.id;this.closest('dialog').close();changerStatutChauffeur(id)">Changer…</button></div>
        </div>
        <div></div>
    </div>
    <div><label>Observations</label><textarea name="observations" id="ch-obs" rows="2"></textarea></div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer</button>
    </div>
</form>
</dialog>

{{-- Dialog Affectation --}}
<dialog id="dlg-affectation">
<h3>{!! $icCar !!} Affecter un véhicule</h3>
<div id="af-nom-chauffeur" style="background:#f8fafc;border:1px solid var(--bord);border-radius:8px;padding:8px 14px;margin-bottom:14px;font-size:13px;font-weight:600;color:var(--bleu)"></div>
<form id="form-affectation" method="POST" action="{{ route('parc.chauffeurs.affecter') }}">
    @csrf
    <input type="hidden" name="chauffeur_id" id="af-chauffeur">
    <div class="form-row">
        <div><label>Véhicule <span class="req">*</span></label>
            <select name="vehicule_id" id="af-vehic" required>
                @foreach($vehicules as $v)<option value="{{ $v->id }}">{{ $v->immatriculation }} ({{ $v->categorieLabel() }})</option>@endforeach
            </select>
        </div>
        <div><label>Rôle <span class="req">*</span></label>
            <select name="role" id="af-role" required>
                <option value="principal">Principal</option><option value="alternant">Alternant</option>
            </select>
        </div>
    </div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Affecter</button>
    </div>
</form>
</dialog>

{{-- Dialog Fiche véhicule --}}
<dialog id="dlg-fiche" style="width:820px;max-width:96vw;max-height:90vh;overflow-y:auto">
<h3>{!! $icCar !!} Fiche véhicule</h3>
<div id="fiche-contenu" style="font-size:13px;line-height:1.5">
    <p style="text-align:center;color:var(--gris)">Chargement...</p>
</div>
<div style="display:flex;justify-content:flex-end;margin-top:16px">
    <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Fermer</button>
</div>
</dialog>

{{-- Dialog Fiche chauffeur --}}
<dialog id="dlg-fiche-ch" style="width:860px;max-width:96vw;max-height:90vh;overflow-y:auto">
<h3>{!! $icUser !!} Fiche chauffeur</h3>
<div id="fiche-ch-contenu" style="font-size:13px;line-height:1.5">
    <p style="text-align:center;color:var(--gris)">Chargement...</p>
</div>
<div style="display:flex;justify-content:flex-end;margin-top:16px">
    <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Fermer</button>
</div>
</dialog>

</div>{{-- /dg-mode --}}

{{-- ==================== TAB DÉPENSES ==================== --}}
<div class="tab-panel" id="tab-depenses">
<div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
    <h3><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 7h20M5 7v12a2 2 0 002 2h10a2 2 0 002-2V7M9 11v4M15 11v4M10 3h4l1 4H9l1-4z"/></svg> Autres dépenses <span class="pill p-cours">{{ ($depenses ?? collect())->count() }}</span></h3>
    @if(!auth()->user()->aRole('direction'))
    <button class="btn sm" onclick="document.getElementById('dlg-depense').showModal()">{!! $icPlus !!} Dépense</button>
    @endif
</div>

@php
    $totalDepenses = ($depenses ?? collect())->sum('montant');
    $typesLabels = ($typesDepense ?? collect())->pluck('libelle', 'code')->toArray();
@endphp

<div style="margin-bottom:12px;font-size:13px;color:var(--gris)">
    Total dépenses : <strong style="color:var(--ko)">{{ number_format($totalDepenses, 0, ',', ' ') }} F</strong>
</div>

@include('parc._filtre', ['cible' => 'tbl-depenses', 'champs' => [
    'type' => ['Tous les types', ($typesDepense ?? collect())->pluck('libelle', 'code')->all()],
    'recherche' => 'Objet, saisi par…']])

<table class="tableau" id="tbl-depenses" style="width:100%">
<thead><tr>
    <th style="width:100px">Date</th>
    <th>Type</th>
    <th style="text-align:right;width:120px">Montant</th>
    <th>Objet de la dépense</th>
    <th style="width:80px">Par</th>
    @if(!auth()->user()->aRole('direction'))<th style="width:120px">Actions</th>@endif
</tr></thead>
<tbody>
@forelse($depenses ?? [] as $dep)
<tr id="dep-row-{{ $dep->id }}" data-ligne data-date="{{ $dep->date_depense->format('Y-m-d') }}" data-type="{{ $dep->type_depense }}" data-montant="{{ (int) $dep->montant }}">
    <td>{{ $dep->date_depense->format('d/m/Y') }}</td>
    <td>{{ $typesLabels[$dep->type_depense] ?? ucfirst(str_replace('_', ' ', $dep->type_depense)) }}</td>
    <td style="text-align:right;font-weight:600;color:var(--ko)">{{ number_format($dep->montant, 0, ',', ' ') }} F</td>
    <td style="font-size:12px;color:var(--gris)">{{ $dep->commentaire ?? '—' }}</td>
    <td style="font-size:11px;color:var(--gris)">{{ $dep->cree_par }}</td>
    @if(!auth()->user()->aRole('direction'))
    <td>
        <div class="act-row">
            @include('parc._doc_btn', ['t' => 'depense', 'id' => $dep->id])
            @if($dep->commentaire)
            <button class="act-btn info" title="Détails" onclick="toggleDetail('dep-{{ $dep->id }}')">{!! $icEye !!}</button>
            @endif
            <button class="act-btn" title="Modifier" onclick="editerDepense({{ $dep->id }})">{!! $icEdit !!}</button>
            @if(auth()->user()->estAdmin())
            <form method="POST" action="{{ route('parc.depenses.destroy', $dep) }}" onsubmit="return demanderMotifSuppression(this,'cette dépense')" style="display:inline">@csrf @method('DELETE')<input type="hidden" name="motif_suppression" class="motif-suppr-input"><button class="act-btn del" title="Supprimer"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button></form>
            @endif
        </div>
    </td>
    @endif
</tr>
@if($dep->commentaire)
<tr class="detail-row" id="dep-{{ $dep->id }}" style="display:none"><td colspan="{{ auth()->user()->aRole('direction') ? 5 : 6 }}"><div class="detail-content"><strong>Objet de la dépense :</strong> {{ $dep->commentaire }}</div></td></tr>
@endif
@empty
<tr><td colspan="{{ auth()->user()->aRole('direction') ? 5 : 6 }}" style="text-align:center;color:var(--gris);padding:20px">Aucune dépense enregistrée</td></tr>
@endforelse
</tbody>
</table>
</div>
</div>

{{-- ==================== TAB EMPRUNTS ==================== --}}
<div class="tab-panel" id="tab-emprunts">
    @include('parc._reports', ['onglet' => 'emprunts'])
<div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
    <h3><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg> Emprunts <span class="pill p-cours">{{ ($emprunts ?? collect())->count() }}</span></h3>
</div>
<div class="note-parc">
    Un emprunt finance toujours une intervention : il se crée depuis la panne (« Statuer ») ou la maintenance (« Réaliser ») en choisissant le financement « Emprunt », puis doit être remboursé ici.
</div>

@php
    $empruntsEnCours = ($emprunts ?? collect())->where('statut', 'en_cours');
    $totalEmprunts = $empruntsEnCours->sum('montant');
    $totalRembourse = $empruntsEnCours->sum('montant_rembourse');
    $soldeTotal = $totalEmprunts - $totalRembourse;
@endphp

<div class="totaux-parc">
    <span>Total emprunté<strong style="color:var(--ko)">{{ number_format($totalEmprunts, 0, ',', ' ') }} F</strong></span>
    <span>Remboursé<strong style="color:var(--ok)">{{ number_format($totalRembourse, 0, ',', ' ') }} F</strong></span>
    <span>Solde dû<strong style="color:{{ $soldeTotal > 0 ? 'var(--ko)' : 'var(--ok)' }}">{{ number_format($soldeTotal, 0, ',', ' ') }} F</strong></span>
</div>

@include('parc._filtre', ['cible' => 'tbl-emprunts', 'champs' => [
    'vehicule' => true,
    'statut' => ['Tous les statuts', ['en_cours' => 'En cours', 'rembourse' => 'Remboursé']],
    'recherche' => 'Prêteur, motif…']])

<table class="tableau" id="tbl-emprunts" style="width:100%">
<thead><tr>
    <th style="width:90px">Date</th>
    <th>Prêteur</th>
    <th>Intervention financée</th>
    <th>Véhicule</th>
    <th style="text-align:right;width:100px">Montant</th>
    <th style="text-align:right;width:100px">Remboursé</th>
    <th style="text-align:right;width:100px">Solde</th>
    <th>À rembourser le</th>
    <th>Statut</th>
    @if(!$estDG)<th style="width:130px">Actions</th> @endif
</tr></thead>
<tbody>
@forelse($emprunts ?? [] as $emp)
@php $soldeEmp = $emp->soldeRestant(); @endphp
<tr data-ligne data-date="{{ $emp->date_emprunt->format('Y-m-d') }}" data-vehicule="{{ $emp->vehicule_id }}" data-statut="{{ $emp->statut === 'rembourse' ? 'rembourse' : 'en_cours' }}" data-montant="{{ (int) $emp->montant }}">
    <td>{{ $emp->date_emprunt->format('d/m/Y') }}</td>
    <td style="font-weight:600">{{ $emp->preteur }}</td>
    <td><span class="pill p-cours" style="font-size:11px">{{ $emp->sourceLabel() }}</span>@if(!$emp->source_id && $emp->source_type === 'autre')<span style="display:block;font-size:10.5px;color:var(--ko)">non rattaché à une intervention</span>@endif</td>
    <td style="font-size:12px">{{ $emp->vehicule?->immatriculation ?? '—' }}</td>
    <td style="text-align:right;font-weight:600;color:var(--ko)">{{ number_format($emp->montant, 0, ',', ' ') }} F</td>
    <td style="text-align:right;color:var(--ok)">{{ number_format($emp->montant_rembourse, 0, ',', ' ') }} F</td>
    <td style="text-align:right;font-weight:700;color:{{ $soldeEmp > 0 ? 'var(--ko)' : 'var(--ok)' }}">{{ number_format($soldeEmp, 0, ',', ' ') }} F</td>
    @php $empRetard = $emp->statut !== 'rembourse' && $emp->date_echeance && $emp->date_echeance->lt(today()); @endphp
    <td>{{ $emp->date_echeance?->format('d/m/Y') ?? 'Non définie' }}@if($empRetard)<span class="pill p-ko" style="display:inline-block;margin-left:4px;font-size:10px">En retard</span>@endif</td>
    <td><span class="pill {{ $emp->statut === 'rembourse' ? 'p-ok' : 'p-ko' }}">{{ $emp->statutLabel() }}</span></td>
    @if(!$estDG)
    <td>
        <div class="act-row">
            @include('parc._doc_btn', ['t' => 'emprunt', 'id' => $emp->id])
            @if($emp->statut !== 'rembourse')
            <button class="act-btn" title="Rembourser" onclick="ouvrirRemboursement({{ $emp->id }}, '{{ addslashes($emp->preteur) }}', {{ $soldeEmp }}, '{{ $emp->date_emprunt ? \Carbon\Carbon::parse($emp->date_emprunt)->format('Y-m-d') : '' }}')" style="color:var(--ok)">{!! $ic('<path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>',14) !!}</button>
            @endif
            @if($emp->motif)
            <button class="act-btn info" title="Détails" onclick="toggleDetail('emp-{{ $emp->id }}')">{!! $icEye !!}</button>
            @endif
            @if(auth()->user()->estAdmin())
            <form method="POST" action="{{ route('parc.emprunts.destroy', $emp) }}" onsubmit="return demanderMotifSuppression(this,'cet emprunt')" style="display:inline">@csrf @method('DELETE')<input type="hidden" name="motif_suppression" class="motif-suppr-input"><button class="act-btn del" title="Supprimer"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button></form>
            @endif
        </div>
    </td>
    @endif
</tr>
@if($emp->motif)
<tr class="detail-row" id="emp-{{ $emp->id }}" style="display:none"><td colspan="{{ $estDG ? 9 : 10 }}"><div class="detail-content"><strong>Motif :</strong> {{ $emp->motif }}@if($emp->modalites)<br><strong>Modalités :</strong> {{ $emp->modalites }}@endif
@if($emp->remboursements->count() > 0)
<div style="margin-top:8px"><strong>Historique remboursements :</strong>
<table style="width:100%;font-size:12px;margin-top:4px"><thead><tr><th>Date</th><th>Montant</th><th>Mode</th><th>Observations</th></tr></thead><tbody>
@foreach($emp->remboursements->sortByDesc('date_remboursement') as $rb)
<tr><td>{{ $rb->date_remboursement->format('d/m/Y') }}</td><td style="font-weight:600;color:var(--ok)">{{ number_format($rb->montant, 0, ',', ' ') }} F</td><td>{{ ucfirst(str_replace('_', ' ', $rb->mode_paiement ?? '—')) }}</td><td style="color:var(--gris)">{{ $rb->observations ?? '—' }}</td></tr>
@endforeach
</tbody></table></div>
@endif
</div></td></tr>
@endif
@empty
<tr><td colspan="{{ $estDG ? 9 : 10 }}" style="text-align:center;color:var(--gris);padding:20px">Aucun emprunt enregistré</td></tr>
@endforelse
</tbody>
</table>
</div>
</div>


{{-- ==================== TAB PRÊTS ACCORDÉS ==================== --}}
<div class="tab-panel" id="tab-prets">
    @include('parc._reports', ['onglet' => 'prets'])
<div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
    <h3><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg> Prêts accordés <span class="pill p-cours">{{ ($pretsAccordes ?? collect())->count() }}</span></h3>
    @if(!$estDG)
    <button class="btn sm" onclick="document.getElementById('dlg-pret').showModal()">{!! $icPlus !!} Prêt</button>
    @endif
</div>

@php
    $pretsEnCours = ($pretsAccordes ?? collect())->where('statut', 'en_cours');
    $totalPrets = $pretsEnCours->sum('montant');
    $totalRembPrets = $pretsEnCours->sum('montant_rembourse');
    $soldePrets = $totalPrets - $totalRembPrets;
@endphp

<div class="totaux-parc">
    <span>Total prêté<strong style="color:var(--ko)">{{ number_format($totalPrets, 0, ',', ' ') }} F</strong></span>
    <span>Remboursé<strong style="color:var(--ok)">{{ number_format($totalRembPrets, 0, ',', ' ') }} F</strong></span>
    <span>Créances<strong style="color:{{ $soldePrets > 0 ? 'var(--ko)' : 'var(--ok)' }}">{{ number_format($soldePrets, 0, ',', ' ') }} F</strong></span>
</div>

@include('parc._filtre', ['cible' => 'tbl-prets', 'champs' => [
    'chauffeur' => true,
    'statut' => ['Tous les statuts', ['en_cours' => 'En cours', 'rembourse' => 'Remboursé', 'irrécouvrable' => 'Irrécouvrable']],
    'recherche' => 'Référence, bénéficiaire…']])

<table class="tableau" id="tbl-prets" style="width:100%">
<thead><tr>
    <th style="width:90px">Date</th>
    <th>Référence</th>
    <th>Bénéficiaire</th>
    <th style="text-align:right;width:100px">Montant</th>
    <th style="text-align:right;width:100px">Remboursé</th>
    <th style="text-align:right;width:100px">Solde</th>
    <th style="width:90px">Statut</th>
    @if(!$estDG)<th style="width:140px">Actions</th>@endif
</tr></thead>
<tbody>
@forelse($pretsAccordes ?? [] as $prt)
<tr data-ligne data-date="{{ $prt->date_pret->format('Y-m-d') }}" data-chauffeur="{{ $prt->beneficiaire }}" data-statut="{{ in_array($prt->statut, ['rembourse', 'irrécouvrable']) ? $prt->statut : 'en_cours' }}" data-montant="{{ (int) $prt->montant }}" onclick="var d=document.getElementById('prt-{{ $prt->id }}');d.style.display=d.style.display=='none'?'table-row':'none'" style="cursor:pointer">
    <td>{{ $prt->date_pret->format('d/m/Y') }}</td>
    <td style="font-weight:600;font-size:12px">{{ $prt->reference }}</td>
    <td>{{ $prt->beneficiaire }}</td>
    <td style="text-align:right;font-weight:600">{{ number_format($prt->montant, 0, ',', ' ') }} F</td>
    <td style="text-align:right;color:var(--ok)">{{ number_format($prt->montant_rembourse ?? 0, 0, ',', ' ') }} F</td>
    <td style="text-align:right;font-weight:700;color:{{ $prt->soldeRestant() > 0 ? 'var(--ko)' : 'var(--ok)' }}">{{ number_format($prt->soldeRestant(), 0, ',', ' ') }} F</td>
    <td><span class="pill {{ $prt->statut == 'rembourse' ? 'p-ok' : 'p-ko' }}">{{ $prt->statutLabel() }}</span></td>
    @if(!$estDG)
    <td onclick="event.stopPropagation()">
        <div style="display:flex;gap:4px">
            @include('parc._doc_btn', ['t' => 'pret', 'id' => $prt->id])
            @if($prt->soldeRestant() > 0)
            <button class="btn sm" onclick="ouvrirRembPret({{ $prt->id }}, '{{ $prt->beneficiaire }}', {{ $prt->soldeRestant() }}, '{{ $prt->date_pret ? \Carbon\Carbon::parse($prt->date_pret)->format('Y-m-d') : '' }}')">Rembourser</button>
            @endif
            @if($estChargeOps)
            <form method="POST" action="{{ route('parc.prets.destroy', $prt) }}" onsubmit="return demanderMotifSuppression(this, 'ce prêt')">
                @csrf @method('DELETE')
                <button class="btn sm ko">{!! $icDel !!}</button>
            </form>
            @endif
        </div>
    </td>
    @endif
</tr>
@if($prt->motif || $prt->remboursements->count() > 0)
<tr class="detail-row" id="prt-{{ $prt->id }}" style="display:none"><td colspan="{{ $estDG ? 7 : 8 }}"><div class="detail-content">
@if($prt->motif)<strong>Motif :</strong> {{ $prt->motif }}<br>@endif
@if($prt->modalites)<strong>Modalités :</strong> {{ $prt->modalites }}<br>@endif
@if($prt->date_echeance)<strong>Échéance :</strong> {{ $prt->date_echeance->format('d/m/Y') }}<br>@endif
@if($prt->remboursements->count() > 0)
<div style="margin-top:8px"><strong>Historique remboursements :</strong>
<table style="width:100%;font-size:12px;margin-top:4px"><thead><tr><th>Date</th><th>Montant</th><th>Mode</th><th>Observations</th></tr></thead><tbody>
@foreach($prt->remboursements->sortByDesc('date_remboursement') as $rb)
<tr><td>{{ $rb->date_remboursement->format('d/m/Y') }}</td><td style="font-weight:600;color:var(--ok)">{{ number_format($rb->montant, 0, ',', ' ') }} F</td><td>{{ ucfirst(str_replace('_', ' ', $rb->mode_paiement ?? '—')) }}</td><td style="color:var(--gris)">{{ $rb->observations ?? '—' }}</td></tr>
@endforeach
</tbody></table></div>
@endif
</div></td></tr>
@endif
@empty
<tr><td colspan="{{ $estDG ? 7 : 8 }}" style="text-align:center;color:var(--gris);padding:20px">Aucun prêt accordé</td></tr>
@endforelse
</tbody>
</table>
</div>
</div>

{{-- ==================== TAB AUTRES RESSOURCES ==================== --}}
<div class="tab-panel" id="tab-ressources">
<div class="panneau liste" style="overflow-x:auto">
<div class="panel-head">
    <h3><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg> Autres ressources <span class="pill p-cours">{{ ($autresRessources ?? collect())->count() }}</span></h3>
    @if(!$estDG)
    <button class="btn sm" onclick="document.getElementById('dlg-ressource').showModal()">{!! $icPlus !!} Ressource</button>
    @endif
</div>

@php $totalRessources = ($autresRessources ?? collect())->sum('montant'); @endphp
<div style="margin-bottom:12px;font-size:13px">
    Total : <strong style="color:var(--ok)">{{ number_format($totalRessources, 0, ',', ' ') }} F</strong>
</div>

@include('parc._filtre', ['cible' => 'tbl-ressources', 'champs' => [
    'vehicule' => true,
    'type' => ['Tous les types', ($typesRessource ?? collect())->pluck('libelle', 'code')->all()],
    'recherche' => 'Source, description…']])

<table class="tableau" id="tbl-ressources" style="width:100%">
<thead><tr>
    <th style="width:90px">Date</th>
    <th>Type</th>
    <th>Source</th>
    <th>Véhicule</th>
    <th style="text-align:right;width:100px">Montant</th>
    <th>Description</th>
    @if(!$estDG)<th style="width:80px">Actions</th>@endif
</tr></thead>
<tbody>
@forelse($autresRessources ?? [] as $res)
<tr data-ligne data-date="{{ $res->date_ressource->format('Y-m-d') }}" data-vehicule="{{ $res->vehicule_id }}" data-type="{{ $res->type_ressource }}" data-montant="{{ (int) $res->montant }}">
    <td>{{ $res->date_ressource->format('d/m/Y') }}</td>
    <td><span class="pill p-cours">{{ $res->typeLibelle() }}</span></td>
    <td>{{ $res->source ?? '—' }}</td>
    <td>{{ $res->vehicule->immatriculation ?? '—' }}</td>
    <td style="text-align:right;font-weight:600;color:var(--ok)">{{ number_format($res->montant, 0, ',', ' ') }} F</td>
    <td style="font-size:12px;color:var(--gris)">{{ $res->description ?? '—' }}</td>
    @if(!$estDG)
    <td>
        <div style="display:flex;gap:4px">
            @include('parc._doc_btn', ['t' => 'ressource', 'id' => $res->id])
            <button class="btn sm sec" title="Modifier" onclick="ouvrirEditRessource({{ $res->id }})">{!! $icEdit !!}</button>
            @if($estChargeOps)
            <form method="POST" action="{{ route('parc.ressources.destroy', $res) }}" onsubmit="return demanderMotifSuppression(this, 'cette ressource')">
                @csrf @method('DELETE')
                <button class="btn sm ko">{!! $icDel !!}</button>
            </form>
            @endif
        </div>
    </td>
    @endif
</tr>
@empty
<tr><td colspan="{{ $estDG ? 6 : 7 }}" style="text-align:center;color:var(--gris);padding:20px">Aucune ressource enregistrée</td></tr>
@endforelse
</tbody>
</table>
</div>
</div>

{{-- Dialog Emprunt --}}
{{-- Dialog Remboursement emprunt --}}
<dialog id="dlg-remb-emprunt" style="width:90vw;max-width:440px;border:none;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,.15)">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
    <h3 id="dlg-re-titre" style="font-size:15px;font-weight:700;color:var(--bleu);margin:0">Remboursement</h3>
    <button onclick="this.closest('dialog').close()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gris)">&times;</button>
</div>
<form method="POST" id="form-remb-emprunt">
    @csrf
    <div style="display:grid;gap:12px">
        <div>
            <label>Montant (F) <span class="req">*</span></label>
            <input type="number" name="montant" id="re-montant" required min="1" placeholder="Montant du remboursement">
            <div id="re-solde-info" style="font-size:11px;color:var(--gris);margin-top:2px"></div>
        </div>
        <div><label>Date remboursement <span class="req">*</span></label><input type="date" name="date_remboursement" id="re-date" value="{{ date('Y-m-d') }}" required></div>
        <div><label>Mode de paiement</label>
            <select data-pastilles name="mode_paiement">
                <option value="">—</option>
                <option value="especes">Espèces</option>
                <option value="mobile_money">Mobile Money</option>
                <option value="cheque">Chèque</option>
                <option value="virement">Virement</option>
                <option value="autre">Autre</option>
            </select>
        </div>
        <div><label>Observations</label><textarea name="observations" rows="2" placeholder="Notes..."></textarea></div>
        <button type="submit" class="btn">Enregistrer le remboursement</button>
    </div>
</form>
</dialog>

{{-- Dialog Dépense --}}
<dialog id="dlg-depense">
<h3 id="dlg-depense-titre">{!! $icDepense !!} Nouvelle dépense</h3>
<form id="form-depense" method="POST" action="{{ route('parc.depenses.store') }}">
    @csrf <div id="depense-method"></div>
    <div class="form-row3">
        <div><label>Date <span class="req">*</span></label><input type="date" name="date_depense" id="de-date" value="{{ date('Y-m-d') }}" required></div>
        <div><label>Type <span class="req">*</span></label>
            <select data-pastilles name="type_depense" id="de-type" required {!! $modalite('depense') !!}>
                <option value="">— Choisir —</option>
                @foreach($typesDepense ?? [] as $td)
                <option value="{{ $td->code }}">{{ $td->libelle }}</option>
                @endforeach
            </select>
        </div>
        <div><label>Montant (F) <span class="req">*</span></label><input type="number" name="montant" id="de-montant" min="1" required placeholder="0"></div>
    </div>
    <div><label>Objet de la dépense</label><textarea name="commentaire" id="de-comment" rows="2" maxlength="500" placeholder="Ex. : facture SODECI de septembre, achat de fournitures de bureau…"></textarea>
        <small style="color:var(--gris);font-size:11px">Dépense de l'entreprise : elle n'est rattachée à aucun véhicule et n'entre pas dans la rentabilité par véhicule.</small></div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer</button>
    </div>
</form>
</dialog>


{{-- Dialog Prêt accordé --}}
<dialog id="dlg-pret" style="width:90vw;max-width:480px;border:none;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,.15)">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
    <h3 style="font-size:15px;font-weight:700;color:var(--bleu);margin:0">Nouveau prêt accordé</h3>
    <button onclick="this.closest('dialog').close()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gris)">&times;</button>
</div>
<form method="POST" action="{{ route('parc.prets.store') }}">
    @csrf
    <div style="display:grid;gap:12px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>Montant (F) <span class="req">*</span></label><input type="number" name="montant" min="1" required placeholder="0"></div>
            <div><label>Date <span class="req">*</span></label><input type="date" name="date_pret" value="{{ date('Y-m-d') }}" required></div>
        </div>
        <div><label>Bénéficiaire <span class="req">*</span></label><input type="text" name="beneficiaire" required maxlength="150" placeholder="Nom du bénéficiaire"></div>
        <div><label>Chauffeur (si applicable)</label>
            <select name="chauffeur_id">
                <option value="">— Aucun —</option>
                @foreach($chauffeurs as $ch)<option value="{{ $ch->id }}">{{ $ch->nomComplet() }}</option>@endforeach
            </select>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>Caisse source</label>
                <select name="caisse_source">
                    @foreach($caisses ?? [] as $ca)<option value="{{ $ca->code }}">{{ $ca->libelle }}</option>@endforeach
                </select>
            </div>
            <div><label>Échéance</label><input type="date" name="date_echeance"></div>
        </div>
        <div><label>Motif</label><textarea name="motif" rows="2" maxlength="500" placeholder="Raison du prêt"></textarea></div>
        <div><label>Modalités de remboursement</label><textarea name="modalites" rows="2" maxlength="500" placeholder="Retenues sur recettes, versements, etc."></textarea></div>
        <button type="submit" class="btn" style="justify-content:center">Enregistrer</button>
    </div>
</form>
</dialog>

{{-- Dialog Remboursement prêt --}}
<dialog id="dlg-remb-pret" style="width:90vw;max-width:440px;border:none;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,.15)">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
    <h3 id="dlg-rp-titre" style="font-size:15px;font-weight:700;color:var(--bleu);margin:0">Remboursement prêt</h3>
    <button onclick="this.closest('dialog').close()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gris)">&times;</button>
</div>
<form method="POST" id="form-remb-pret">
    @csrf
    <div style="display:grid;gap:12px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>Montant (F) <span class="req">*</span></label><input type="number" name="montant" id="rp-montant" min="1" required></div>
            <div><label>Date <span class="req">*</span></label><input type="date" name="date_remboursement" value="{{ date('Y-m-d') }}" required></div>
        </div>
        <div><label>Mode paiement</label>
            <select data-pastilles name="mode_paiement">
                <option value="especes">Espèces</option>
                <option value="mobile_money">Mobile Money</option>
                <option value="cheque">Chèque</option>
                <option value="virement">Virement</option>
                <option value="autre">Autre</option>
            </select>
        </div>
        <div><label>Caisse destination</label>
            <select name="caisse_destination">
                @foreach($caisses ?? [] as $ca)<option value="{{ $ca->code }}">{{ $ca->libelle }}</option>@endforeach
            </select>
        </div>
        <div><label>Observations</label><textarea name="observations" rows="2" maxlength="500"></textarea></div>
        <button type="submit" class="btn" style="justify-content:center">Enregistrer</button>
    </div>
</form>
</dialog>

{{-- Dialog Autre ressource --}}
<dialog id="dlg-ressource" style="width:90vw;max-width:480px;border:none;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,.15)">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
    <h3 style="font-size:15px;font-weight:700;color:var(--bleu);margin:0">Nouvelle ressource</h3>
    <button onclick="this.closest('dialog').close()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--gris)">&times;</button>
</div>
<form method="POST" action="{{ route('parc.ressources.store') }}" id="form-ressource">
    @csrf <div id="ressource-method"></div>
    <div style="display:grid;gap:12px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>Date <span class="req">*</span></label><input type="date" name="date_ressource" id="rs-date" value="{{ date('Y-m-d') }}" required></div>
            <div><label>Type <span class="req">*</span></label>
                <select data-pastilles name="type_ressource" id="rs-type" required {!! $modalite('autre_ressource') !!}>
                    <option value="">— Choisir —</option>
                    @foreach($typesRessource ?? [] as $tr)<option value="{{ $tr->code }}">{{ $tr->libelle }}</option>@endforeach
                </select>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>Montant (F) <span class="req">*</span></label><input type="number" name="montant" id="rs-montant" min="1" required placeholder="0"></div>
            <div><label>Source</label><input type="text" name="source" id="rs-source" maxlength="150" placeholder="Origine"></div>
        </div>
        <div><label>Véhicule (optionnel)</label>
            <select name="vehicule_id" id="rs-vehicule">
                <option value="">— Aucun —</option>
                @foreach($vehicules as $v)<option value="{{ $v->id }}">{{ $v->immatriculation }}</option>@endforeach
            </select>
        </div>
        <div><label>Caisse destination</label>
            <select name="caisse_destination" id="rs-caisse">
                @foreach($caisses ?? [] as $ca)<option value="{{ $ca->code }}">{{ $ca->libelle }}</option>@endforeach
            </select>
        </div>
        <div><label>Description</label><textarea name="description" id="rs-desc" rows="2" maxlength="500"></textarea></div>
        <div style="display:flex;gap:10px;justify-content:flex-end">
            <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn">Enregistrer</button>
        </div>
    </div>
</form>
</dialog>

{{-- Dossier documentaire d'une opération et aperçu des pièces --}}
<dialog id="dlg-docs" aria-label="Documents">
    <button type="button" class="dlg-fermer" onclick="this.closest('dialog').close()" aria-label="Fermer"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    <div id="docs-contenu"></div>
</dialog>
<dialog id="dlg-apercu" aria-label="Aperçu du document">
    <button type="button" class="dlg-fermer" onclick="this.closest('dialog').close()" aria-label="Fermer"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    <div class="apercu-tete"><strong id="apercu-titre"></strong><a id="apercu-dl" href="#"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> Télécharger</a></div>
    <div class="apercu-corps garder-couleurs" id="apercu-corps"></div>
</dialog>

@endsection

@php
$_vData = [];
foreach($vehicules as $_v) {
    $_vChauffs = $_v->chauffeurs->where('pivot.actif', true)->where('statut', 'actif')->map(fn($c) => [
        'id' => $c->id, 'nom' => $c->nomComplet(), 'role' => $c->pivot->role,
    ])->values()->toArray();
    $_vData[$_v->id] = [
        'immatriculation' => $_v->immatriculation,
        'categorie' => $_v->categorie ?? 'taxi',
        'marque' => $_v->marque,
        'modele' => $_v->modele,
        'chauffeur_affecte' => $_v->chauffeur_affecte,
        'kilometrage' => $_v->kilometrage,
        'date_mise_en_service' => $_v->date_mise_en_service ? $_v->date_mise_en_service->format('Y-m-d') : '',
        'statut' => $_v->statut,
        'statut_label' => $_v->statutLabel(),
        'statut_classe' => $_v->statutClasse(),
        'objectif_recette' => $_v->objectif_recette,
        'observations' => $_v->observations,
        'chauffeurs' => $_vChauffs,
    ];
}
$_photosPannes = \App\Models\Document::where('documentable_type', 'panne')->where('mime', 'like', 'image/%')->pluck('documentable_id')->flip();
$_photosMaint = \App\Models\Document::where('documentable_type', 'maintenance')->where('mime', 'like', 'image/%')->pluck('documentable_id')->flip();
$_pData = [];
foreach($pannes as $_p) {
    $_pData[$_p->id] = [
        'a_photo' => $_photosPannes->has($_p->id),
        'vehicule_id' => $_p->vehicule_id,
        'emprunt_id' => $_p->emprunt_id,
        'date_declaration' => $_p->date_declaration ? $_p->date_declaration->format('Y-m-d') : '',
        'description' => $_p->description,
        'urgence' => $_p->urgence,
        'diagnostic' => $_p->diagnostic,
        'decision' => $_p->decision,
        'date_debut_intervention' => $_p->date_debut_intervention ? $_p->date_debut_intervention->format('Y-m-d') : '',
        'date_cloture' => $_p->date_cloture ? $_p->date_cloture->format('Y-m-d') : '',
        'cout_reel' => $_p->cout_reel,
        'statut' => $_p->statut,
        'loc' => $_p->relationLoaded('localisation') ? $_p->localisation?->pourFormulaire() : null,
        'lignes' => $_p->lignes->map(fn($l) => [
            'id' => $l->id, 'designation' => $l->designation,
            'quantite' => $l->quantite, 'prix_unitaire' => $l->prix_unitaire,
            'montant' => $l->montant,
        ])->values()->toArray(),
    ];
}
$_rData = [];
foreach($recettes as $_r) {
    $_rData[$_r->id] = [
        'date' => $_r->date->format('Y-m-d'),
        'vehicule_id' => $_r->vehicule_id,
        'chauffeur' => $_r->chauffeur,
        'recette' => $_r->recette,
        'pointage' => $_r->pointage ?? 0,
        'mode_remise' => $_r->mode_remise,
        'controle_par' => $_r->controle_par,
        'observations' => $_r->observations,
        'motif_absence' => $_r->motif_absence,
        'perspective' => $_r->perspective ?? '',
        'valide_par' => $_r->valide_par,
        'justification_valable' => $_r->justification_valable ?? null,
    ];
}
// Fusionner les recettes de la grille du jour (garantit que les records visibles sont toujours editables)
foreach($grilleJour as $_g) {
    if (!empty($_g['recette']) && !isset($_rData[$_g['recette']->id])) {
        $_r = $_g['recette'];
        $_rData[$_r->id] = [
            'date' => $_r->date->format('Y-m-d'),
            'vehicule_id' => $_r->vehicule_id,
            'chauffeur' => $_r->chauffeur,
            'recette' => $_r->recette,
            'pointage' => $_r->pointage ?? 0,
            'mode_remise' => $_r->mode_remise,
            'controle_par' => $_r->controle_par,
            'observations' => $_r->observations,
            'motif_absence' => $_r->motif_absence,
            'perspective' => $_r->perspective ?? '',
            'valide_par' => $_r->valide_par,
            'justification_valable' => $_r->justification_valable ?? null,
        ];
    }
}
$_mData = [];
foreach($maintenances as $_m) {
    $_mData[$_m->id] = [
        'a_photo' => $_photosMaint->has($_m->id),
        'vehicule_id' => $_m->vehicule_id,
        'type_echeance' => $_m->type_echeance,
        'derniere_realisation' => $_m->derniere_realisation ? $_m->derniere_realisation->format('Y-m-d') : '',
        'prochaine_echeance' => $_m->prochaine_echeance ? $_m->prochaine_echeance->format('Y-m-d') : '',
        'observations' => $_m->observations,
        'statut' => $_m->statut ?? 'planifiee',
        'date_realisation' => $_m->date_realisation ? $_m->date_realisation->format('Y-m-d') : '',
        'cout' => $_m->cout,
        'prestataire' => $_m->prestataire,
        'vehicule_label' => $_m->vehicule->immatriculation ?? '?',
        'type_label' => $_m->typeLabel(),
        'emprunt' => (bool) ($_m->depense_id && \App\Models\Depense::whereKey($_m->depense_id)->whereNotNull('emprunt_id')->exists()),
        'lignes' => $_m->lignes->map(fn($l) => ['designation' => $l->designation, 'quantite' => $l->quantite, 'prix_unitaire' => $l->prix_unitaire])->values()->toArray(),
        'loc' => $_m->relationLoaded('localisation') ? $_m->localisation?->pourFormulaire() : null,
    ];
}
$_peData = [];
foreach($penalites as $_pe) {
    $_peData[$_pe->id] = [
        'vehicule_id' => $_pe->vehicule_id,
        'date_infraction' => $_pe->date_infraction->format('Y-m-d'),
        'type' => $_pe->type,
        'chauffeur' => $_pe->chauffeur,
        'lieu' => $_pe->lieu,
        'description' => $_pe->description,
        'montant' => $_pe->montant,
        'statut' => $_pe->statut,
        'date_paiement' => $_pe->date_paiement ? $_pe->date_paiement->format('Y-m-d') : '',
        'observations' => $_pe->observations,
        'loc' => $_pe->relationLoaded('localisation') ? $_pe->localisation?->pourFormulaire() : null,
    ];
}
$_chData = [];
foreach($chauffeurs as $_ch) {
    $_chData[$_ch->id] = [
        'nom' => $_ch->nom,
        'prenom' => $_ch->prenom,
        'numero_permis' => $_ch->numero_permis,
        'telephone' => $_ch->telephone,
        'statut' => $_ch->statut,
        'observations' => $_ch->observations,
        'affectations' => $_ch->vehicules->where('pivot.actif', true)->map(fn($x) => ['id' => $x->id, 'immat' => $x->immatriculation, 'role' => $x->pivot->role ?? 'principal'])->values()->toArray(),
    ];
}
$_depData = [];
foreach($depenses ?? [] as $_dep) {
    $_depData[$_dep->id] = [
        'date_depense' => $_dep->date_depense->format('Y-m-d'),
        'type_depense' => $_dep->type_depense,
        'vehicule_id' => $_dep->vehicule_id,
        'montant' => $_dep->montant,
        'commentaire' => $_dep->commentaire,
    ];
}
$_vLabels = [];
foreach($vehicules as $_v) {
    $_vLabels[$_v->id] = $_v->immatriculation . ' (' . $_v->categorieLabel() . ')';
}
@endphp

@push('scripts')
<script>
function changerExercice(soumettre){
    var actif=document.querySelector('.tab-panel.actif');
    if(actif) document.getElementById('ex-tab').value=actif.id.replace('tab-','');
    if(soumettre !== false) document.getElementById('form-exercice').submit();
}
/* Exercice choisi : ses bornes remplissent « du / au » ; « Toutes les périodes » les vide */
function choisirExercice(sel){
    var o=sel.selectedOptions[0], f=sel.form;
    if(!sel.value) return;
    f.querySelector('#ex-cle').value=sel.value;
    f.du.value=o.dataset.du||''; f.au.value=o.dataset.au||'';
    if(sel.value==='tous'){ f.du.value=''; f.au.value=''; }
    changerExercice();
}
var ESPACES={flotte:['vehicules','chauffeurs','maint','pannes','carte'],finances:['recettes','recouv','penal','depenses','emprunts','prets','ressources']};
function espaceDe(nom){ for(var e in ESPACES){ if(ESPACES[e].indexOf(nom)>=0) return e; } return 'accueil'; }
function changerOnglet(nom){
    if(!document.getElementById('tab-'+nom)) nom='accueil';
    var esp=espaceDe(nom);
    document.querySelectorAll('.tab-panel').forEach(function(p){p.classList.remove('actif')});
    document.querySelectorAll('.tab-btn').forEach(function(b){b.classList.remove('actif')});
    document.getElementById('tab-'+nom).classList.add('actif');
    var btn=document.querySelector('.tab-btn[data-onglet="'+nom+'"]');
    if(btn) btn.classList.add('actif');
    document.querySelectorAll('.parc-nav .espace').forEach(function(b){b.classList.toggle('actif', b.dataset.espace===esp)});
    document.querySelectorAll('.parc-nav .sous-onglets').forEach(function(z){z.classList.toggle('actif', z.dataset.espace===esp)});
    if(esp!=='accueil'){ try{ sessionStorage.setItem('parc-'+esp, nom); }catch(e){} }
    // L'adresse garde l'onglet : un rechargement ou un changement de période y revient
    var u=new URL(location.href); if(nom==='accueil') u.searchParams.delete('tab'); else u.searchParams.set('tab', nom);
    history.replaceState(null, '', u);
    var ex=document.getElementById('ex-tab'); if(ex) ex.value = nom==='accueil' ? '' : nom;
    if(nom==='carte' && window.CarteParc) CarteParc.afficher();
}
/* Ouvre un espace sur son dernier sous-onglet consulté */
function ouvrirEspace(esp){
    var dernier=null; try{ dernier=sessionStorage.getItem('parc-'+esp); }catch(e){}
    changerOnglet(dernier && ESPACES[esp].indexOf(dernier)>=0 ? dernier : ESPACES[esp][0]);
}
// Onglet demandé (?tab=), sinon l'accueil « Aujourd'hui »
(function(){
    var t=new URLSearchParams(window.location.search).get('tab');
    changerOnglet(t && document.getElementById('tab-'+t) ? t : 'accueil');
})();

@php
$_chauffActifs = $chauffeurs->where('statut','actif')->map(fn($c) => ['id'=>$c->id,'nom'=>$c->nomComplet()])->values()->toArray();
@endphp
var chauffeursActifs = @json($_chauffActifs);
var chauffRowIdx = 0;

function ajouterChauffeurRow(chauffeurId, role){
    chauffeurId = chauffeurId || '';
    role = role || 'principal';
    var idx = chauffRowIdx++;
    var html = '<div class="form-row" style="margin-bottom:6px;align-items:flex-end" id="ch-row-'+idx+'">';
    html += '<div><label>Chauffeur</label><select name="chauffeurs_ids[]" style="width:100%;padding:8px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px">';
    html += '<option value="">— Choisir —</option>';
    chauffeursActifs.forEach(function(c){ html += '<option value="'+c.id+'"'+(c.id==chauffeurId?' selected':'')+'>'+c.nom+'</option>'; });
    html += '</select></div>';
    html += '<div><label>Rôle</label><select name="chauffeurs_roles[]" style="width:100%;padding:8px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px">';
    html += '<option value="principal"'+(role==='principal'?' selected':'')+'>Principal</option>';
    html += '<option value="alternant"'+(role==='alternant'?' selected':'')+'>Alternant</option>';
    html += '</select></div>';
    html += '<div><button type="button" class="btn sm ko" onclick="document.getElementById(\'ch-row-'+idx+'\').remove()" style="margin-bottom:1px">✕</button></div>';
    html += '</div>';
    document.getElementById('v-chauffeurs-list').insertAdjacentHTML('beforeend', html);
}

var vehiculesData = @json($_vData);
var pannesData = @json($_pData);

/* --- Liaison dynamique véhicule → chauffeur(s) affecté(s) --- */
function majChauffeurs(vehicId, selectId, valeur){
    var sel=document.getElementById(selectId); if(!sel)return;
    sel.innerHTML='<option value="">— Chauffeur —</option>';
    var v=vehiculesData[vehicId];
    var nomsAffectes={};
    if(v && v.chauffeurs && v.chauffeurs.length>0){
        v.chauffeurs.forEach(function(c){
            var opt=document.createElement('option');
            opt.value=c.nom;
            opt.textContent=c.nom+' ('+c.role+')';
            sel.appendChild(opt);
            nomsAffectes[c.nom]=true;
        });
        // Ajouter les autres chauffeurs actifs apres separateur
        var autres=chauffeursActifs.filter(function(c){return !nomsAffectes[c.nom];});
        if(autres.length>0){
            var sep=document.createElement('option');
            sep.disabled=true;sep.textContent='── Autres chauffeurs ──';
            sel.appendChild(sep);
            autres.forEach(function(c){
                var opt=document.createElement('option');
                opt.value=c.nom;
                opt.textContent=c.nom;
                sel.appendChild(opt);
            });
        }
    } else {
        chauffeursActifs.forEach(function(c){
            var opt=document.createElement('option');
            opt.value=c.nom;
            opt.textContent=c.nom;
            sel.appendChild(opt);
        });
    }
    if(valeur) sel.value=valeur;
}
// Init au chargement de la page : peupler le premier véhicule sélectionné
document.addEventListener('DOMContentLoaded',function(){
    var rv=document.getElementById('r-vehic');
    if(rv && rv.value) majChauffeurs(rv.value,'r-chauff');
    var pv=document.getElementById('pe-vehic');
    if(pv && pv.value) majChauffeurs(pv.value,'pe-chauff');
});
var recettesData = @json($_rData);
var maintData = @json($_mData);
var maintIntervalles = @json($typesMaintenance->pluck('intervalle_jours', 'code'));
document.addEventListener('modalite-ajoutee', function(e){ if (e.detail.categorie === 'maintenance') maintIntervalles[e.detail.code] = e.detail.intervalle_jours; });
var penalData = @json($_peData);
var chauffeurData = @json($_chData);
var depensesData = @json($_depData);
var vLabels = @json($_vLabels);

function toggleDetail(id){var r=document.getElementById(id);if(r)r.style.display=r.style.display==='none'?'':'none';}

/* Statut : saisi à l'entrée dans le parc, puis changé uniquement par l'action dédiée (historisée) */
function vStatutMode(id, d){
    var bloc=document.getElementById('v-statut-bloc'), info=document.getElementById('v-statut-info'), sel=document.getElementById('v-statut');
    if(!bloc)return;
    bloc.hidden=!!id; sel.disabled=!!id; info.hidden=!id;
    if(id&&d){var p=document.getElementById('v-statut-pill');p.className='pill '+d.statut_classe;p.textContent=d.statut_label;
        var l=document.getElementById('v-statut-lien');if(l){l.dataset.id=id;l.hidden={{ $estDG ? 'true' : 'false' }};}}
}
function changerStatutVehicule(id){
    var d=vehiculesData[id], dlg=document.getElementById('dlg-statut-vehicule'); if(!d||!dlg)return;
    var f=document.getElementById('form-statut-vehicule');
    f.reset(); f.action='{{ url("parc/vehicules") }}/'+id+'/statut';
    document.getElementById('vst-immat').textContent=d.immatriculation;
    var a=document.getElementById('vst-actuel'); a.className='pill '+d.statut_classe; a.textContent=d.statut_label;
    f.querySelectorAll('.vs-opt').forEach(function(o){var c=o.dataset.code===d.statut;o.classList.toggle('courant',c);o.querySelector('input').disabled=c;});
    document.getElementById('vst-date').value=new Date(Date.now()-new Date().getTimezoneOffset()*60000).toISOString().slice(0,10);
    document.getElementById('vst-chauffs').textContent=(d.chauffeurs&&d.chauffeurs.length)?' ('+d.chauffeurs.map(function(c){return c.nom}).join(', ')+')':'';
    vsMaj(); dlg.showModal();
}
function vsMaj(){
    var f=document.getElementById('form-statut-vehicule'), c=f.querySelector('input[name=statut]:checked'), v=c?c.value:'';
    document.getElementById('vst-retour-bloc').hidden=v!=='immobilise';
    if(v!=='immobilise')document.getElementById('vst-retour').value='';
    document.getElementById('vst-retour').min=document.getElementById('vst-date').value||'';
    var m=document.getElementById('vst-motif'); m.required=!!v&&v!=='en_service';
    document.getElementById('vst-motif-req').hidden=v==='en_service';
    m.placeholder=v==='en_service'?'Facultatif : réparation terminée, papiers régularisés…':(v==='reforme'?'Ex. : épave, vente, restitution au propriétaire…':'Ex. : panne moteur au garage, accident, saisie, papiers expirés…');
    document.getElementById('vst-alerte').hidden=v!=='reforme';
    document.getElementById('vst-valider').textContent=v==='reforme'?'Sortir définitivement du parc':'Enregistrer le statut';
    document.getElementById('vst-valider').classList.toggle('danger',v==='reforme');
}
document.addEventListener('DOMContentLoaded',function(){var d=document.getElementById('vst-date');if(d)d.addEventListener('change',vsMaj);});
function editVehicule(id){
    var d=vehiculesData[id]; if(!d)return;
    document.getElementById('dlg-vehicule-titre').innerHTML='{!! $icCar !!} Modifier le véhicule';
    document.getElementById('form-vehicule').action='{{ url("parc/vehicules") }}/'+id;
    document.getElementById('vehicule-method').innerHTML='<input type="hidden" name="_method" value="PUT">';
    document.getElementById('v-immat').value=d.immatriculation;
    document.getElementById('v-cat').value=d.categorie||'taxi';
    document.getElementById('v-marque').value=d.marque||'';
    document.getElementById('v-modele').value=d.modele||'';
    document.getElementById('v-chauff').value=d.chauffeur_affecte||'';
    document.getElementById('v-km').value=d.kilometrage||'';
    document.getElementById('v-dms').value=d.date_mise_en_service||'';
    document.getElementById('v-statut').value=d.statut;
    vStatutMode(id, d);
    document.getElementById('v-obj').value=d.objectif_recette||'';
    document.getElementById('v-obs').value=d.observations||'';
    // Charger chauffeurs existants
    document.getElementById('v-chauffeurs-list').innerHTML='';
    chauffRowIdx=0;
    if(d.chauffeurs && d.chauffeurs.length>0){
        d.chauffeurs.forEach(function(c){ ajouterChauffeurRow(c.id, c.role); });
    }
    document.getElementById('dlg-vehicule').showModal();
}

function editPanne(id){
    var d=pannesData[id]; if(!d)return;
    pjPhotoDeja('dlg-panne', d.a_photo);
    document.getElementById('dlg-panne-titre').innerHTML='{!! $icWrench !!} Modifier la déclaration';
    document.getElementById('form-panne').action='{{ url("parc/pannes") }}/'+id;
    document.getElementById('panne-method').innerHTML='<input type="hidden" name="_method" value="PUT">';
    document.getElementById('p-vehic').value=d.vehicule_id;
    document.getElementById('p-date').value=d.date_declaration||'';
    document.getElementById('p-desc').value=d.description;
    document.getElementById('p-urg').value=d.urgence;
    document.getElementById('p-statut').value=d.statut||'declaree';
    document.getElementById('p-diag').value=d.diagnostic||'';
    document.getElementById('p-deci').value=d.decision||'';
    document.getElementById('p-cout').value=d.cout_reel||'';
    document.getElementById('p-ddi').value=d.date_debut_intervention||'';
    document.getElementById('p-dcl').value=d.date_cloture||'';
    Lieu.remplir('dlg-panne', d.loc);
    document.getElementById('dlg-panne').showModal();
}
function statuerPanne(id){
    var d=pannesData[id]; if(!d)return;
    pjPhotoDeja('dlg-statuer', d.a_photo);
    var vLabel=''; document.querySelectorAll('#p-vehic option').forEach(function(o){if(o.value==d.vehicule_id)vLabel=o.textContent});
    document.getElementById('form-statuer').action='{{ url("parc/pannes") }}/'+id;
    // Une panne déjà financée par emprunt ne peut pas en ouvrir un second (l'emprunt suit la facture)
    var fin=document.querySelector('#s-financement select[name="source_financement"]');
    fin.value='entreprise'; toggleEmpruntFields(fin);
    document.getElementById('s-financement').style.display=d.emprunt_id?'none':'';
    document.getElementById('s-financement-info').style.display=d.emprunt_id?'':'none';
    document.getElementById('s-vehic').value=d.vehicule_id;
    document.getElementById('s-date').value=d.date_declaration||'';
    document.getElementById('s-desc').value=d.description;
    document.getElementById('s-urg').value=d.urgence;
    document.getElementById('s-info-vehic').textContent=vLabel;
    document.getElementById('s-info-date').textContent=dateCourte(d.date_declaration);
    document.getElementById('s-info-urg').textContent=d.urgence?'urgence '+String(d.urgence).toLowerCase():'';
    document.getElementById('s-info-desc').textContent=d.description;
    document.getElementById('s-diag').value=d.diagnostic||'';
    // Décision retirée de la liste depuis : on la garde proposée pour cette panne
    var deci=document.getElementById('s-deci');
    if(d.decision && !Array.prototype.some.call(deci.options,function(o){return o.value===d.decision;})){
        var od=new Option(d.decision,d.decision); var aj=deci.querySelector('option[data-ajout]');
        deci.insertBefore(od,aj||null);
    }
    deci.value=d.decision||'';
    document.getElementById('s-cout').value=d.cout_reel||'';
    document.getElementById('s-statut').value=d.statut;
    document.getElementById('s-ddi').value=d.date_debut_intervention||'';
    document.getElementById('s-dcl').value=d.date_cloture||'';
    // Charger les lignes d'intervention existantes
    _currentPanneId = id;
    var tbody=document.getElementById('s-lignes-body');
    if(tbody){
        tbody.innerHTML='';
        if(d.lignes && d.lignes.length>0){
            d.lignes.forEach(function(l){ renderLigneRow(l); });
        }
        recalcTotalLignes();
    }
    Lieu.remplir('dlg-statuer', d.loc);
    document.getElementById('dlg-statuer').showModal();
}

/* Modifier la facture d'une panne (même clôturée) ou d'une maintenance réalisée : la facture est renvoyée en entier */
var _faN=0;
function modifierFacture(type, id){
    var d=type==='panne'?pannesData[id]:maintData[id], dlg=document.getElementById('dlg-facture'); if(!d||!dlg)return;
    var f=document.getElementById('form-facture'); f.reset();
    f.action=(type==='panne'?'{{ url("parc/pannes") }}/':'{{ url("parc/maintenances") }}/')+id+'/facture';
    var vLabel=''; if(type==='panne')document.querySelectorAll('#p-vehic option').forEach(function(o){if(o.value==d.vehicule_id)vLabel=o.textContent});
    document.getElementById('fa-objet').textContent=type==='panne'?('Panne · '+(vLabel||'')):(d.type_label+' · '+(d.vehicule_label||''));
    document.getElementById('fa-sous').textContent=type==='panne'?('· déclarée le '+dateCourte(d.date_declaration)+' · '+(d.description||'')):('· réalisée le '+dateCourte(d.date_realisation));
    var m=type==='maintenance'; document.getElementById('fa-maint').style.display=m?'':'none';
    ['fa-prest','fa-date'].forEach(function(x){var e=document.getElementById(x);e.required=m;e.disabled=!m;});
    if(m){document.getElementById('fa-prest').value=d.prestataire||'';document.getElementById('fa-date').value=d.date_realisation||'';}
    document.getElementById('fa-emprunt').hidden=!(type==='panne'?d.emprunt_id:d.emprunt);
    document.getElementById('fa-avant').textContent=formatN((type==='panne'?d.cout_reel:d.cout)||0);
    dlg.dataset.type=type;
    document.getElementById('fa-body').innerHTML=''; _faN=0;
    (d.lignes||[]).forEach(function(l){faLigne(l.designation,l.quantite,l.prix_unitaire);});
    var c0=(type==='panne'?d.cout_reel:d.cout)||0;
    if(!(d.lignes||[]).length&&c0>0)faLigne('Montant global de la facture (saisie antérieure au détail)',1,c0); /* ne pas faire tomber le coût à 0 */
    faTotal(); dlg.showModal();
}
function faLigne(desig,qte,pu){
    var i=_faN++, tr=document.createElement('tr');
    tr.innerHTML='<td><input name="lignes['+i+'][designation]" required maxlength="200"></td>'
        +'<td class="c"><input type="number" class="q" name="lignes['+i+'][quantite]" min="1" required oninput="faTotal()"></td>'
        +'<td class="d"><input type="number" class="pu" name="lignes['+i+'][prix_unitaire]" min="0" required oninput="faTotal()"></td>'
        +'<td class="d mt"></td>'
        +'<td class="c"><button type="button" class="act-btn del" title="Retirer la ligne" aria-label="Retirer la ligne" onclick="this.closest(\'tr\').remove();faTotal()">{!! $icDel !!}</button></td>';
    var in_=tr.querySelectorAll('input'); in_[0].value=desig; in_[1].value=qte; in_[2].value=pu;
    document.getElementById('fa-body').appendChild(tr);
}
function faAjouter(){
    var d=document.getElementById('fa-n-desig'), q=document.getElementById('fa-n-qte'), p=document.getElementById('fa-n-pu');
    if(!d.value.trim()){d.focus();return;} if(p.value===''){p.focus();return;}
    faLigne(d.value.trim(), parseInt(q.value)||1, parseInt(p.value)||0);
    d.value=''; q.value='1'; p.value=''; d.focus(); faTotal();
}
function faTotal(){
    var t=0, rows=document.querySelectorAll('#fa-body tr:not(.vide)');
    rows.forEach(function(tr){var i=tr.querySelectorAll('input');var m=(parseInt(i[1].value)||0)*(parseInt(i[2].value)||0);tr.querySelector('.mt').textContent=formatN(m).replace(/\u202f/g,' ');t+=m;});
    var b=document.getElementById('fa-body'), v=b.querySelector('.vide');
    if(!rows.length&&!v)b.insertAdjacentHTML('beforeend','<tr class="vide"><td colspan="5">Aucune ligne : ajoutez-en au-dessus.</td></tr>');
    if(rows.length&&v)v.remove();
    document.getElementById('fa-total').textContent=formatN(t).replace(/\u202f/g,' ');
}
function faValider(){
    if(document.getElementById('fa-n-desig').value.trim()&&document.getElementById('fa-n-pu').value!=='')faAjouter();
    var n=document.querySelectorAll('#fa-body tr:not(.vide)').length;
    if(!n&&document.getElementById('dlg-facture').dataset.type==='maintenance'){alert('La facture doit compter au moins une ligne.');return false;}
    return true;
}

var _currentPanneId = null;

function renderLigneRow(l){
    var tbody=document.getElementById('s-lignes-body'); if(!tbody) return;
    var tr=document.createElement('tr');
    tr.setAttribute('data-ligne-id', l.id);
    tr.style.borderBottom='1px solid var(--bord)';
    tr.innerHTML='<td style="padding:5px 8px">'+escH(l.designation)+'</td>'
        +'<td style="text-align:center;padding:5px 4px">'+l.quantite+'</td>'
        +'<td style="text-align:right;padding:5px 4px">'+formatN(l.prix_unitaire)+'</td>'
        +'<td style="text-align:right;padding:5px 4px">'+formatN(l.montant)+'</td>'
        +'<td style="text-align:center;padding:5px 4px">'
        +'<button type="button" class="btn sm" onclick="editLigneIntervention('+l.id+')" title="Modifier" style="padding:2px 6px;font-size:11px">M</button> '
        +'<button type="button" class="btn sm ko" onclick="supprimerLigneIntervention('+l.id+')" title="Supprimer" style="padding:2px 6px;font-size:11px">X</button>'
        +'</td>';
    tbody.appendChild(tr);
}

function dateCourte(v){ return v ? String(v).slice(0,10).split('-').reverse().join('/') : ''; }
function escH(s){ var d=document.createElement('div'); d.textContent=s; return d.innerHTML.replace(/"/g,'&quot;'); }
function formatN(n){ return Number(n).toLocaleString('fr-FR'); }

function recalcTotalLignes(){
    var rows=document.querySelectorAll('#s-lignes-body tr');
    var total=0;
    rows.forEach(function(tr){
        var cells=tr.querySelectorAll('td');
        if(cells.length>=4){
            var mt=cells[3].textContent.replace(/\s/g,'').replace(/,/g,'');
            total+=parseInt(mt)||0;
        }
    });
    var el=document.getElementById('s-lignes-total');
    if(el) el.textContent=formatN(total);
    var coutEl=document.getElementById('s-cout');
    if(coutEl) coutEl.value=total;
}

function ajouterLigneIntervention(){
    var desig=document.getElementById('sl-desig').value.trim();
    var qte=parseInt(document.getElementById('sl-qte').value)||1;
    var pu=parseInt(document.getElementById('sl-pu').value)||0;
    if(!desig){ alert('Designation obligatoire'); return; }
    if(pu<=0){ alert('Prix unitaire obligatoire'); return; }
    var fd=new FormData();
    fd.append('_token','{{ csrf_token() }}');
    fd.append('designation',desig);
    fd.append('quantite',qte);
    fd.append('prix_unitaire',pu);
    fetch('{{ url("parc/pannes") }}/'+_currentPanneId+'/lignes',{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){ return r.json(); })
    .then(function(data){
        if(data.success){
            renderLigneRow(data.ligne);
            recalcTotalLignes();
            document.getElementById('sl-desig').value='';
            document.getElementById('sl-qte').value='1';
            document.getElementById('sl-pu').value='';
            // Mettre a jour pannesData
            if(pannesData[_currentPanneId]){
                if(!pannesData[_currentPanneId].lignes) pannesData[_currentPanneId].lignes=[];
                pannesData[_currentPanneId].lignes.push(data.ligne);
                pannesData[_currentPanneId].cout_reel=data.cout_reel;
            }
        } else { alert(data.message||'Erreur'); }
    }).catch(function(e){ alert('Erreur reseau'); });
}

function editLigneIntervention(ligneId){
    var tr=document.querySelector('#s-lignes-body tr[data-ligne-id="'+ligneId+'"]');
    if(!tr) return;
    var cells=tr.querySelectorAll('td');
    var oldDesig=cells[0].textContent;
    var oldQte=cells[1].textContent;
    var oldPu=cells[2].textContent.replace(/\s/g,'').replace(/,/g,'');
    cells[0].innerHTML='<input type="text" value="'+escH(oldDesig)+'" style="width:100%;padding:3px 6px;border:1px solid var(--bord);border-radius:4px;font-size:12px" id="el-d-'+ligneId+'">';
    cells[1].innerHTML='<input type="number" value="'+oldQte+'" min="1" style="width:50px;padding:3px 4px;border:1px solid var(--bord);border-radius:4px;font-size:12px;text-align:center" id="el-q-'+ligneId+'">';
    cells[2].innerHTML='<input type="number" value="'+oldPu+'" min="0" style="width:75px;padding:3px 4px;border:1px solid var(--bord);border-radius:4px;font-size:12px;text-align:right" id="el-p-'+ligneId+'">';
    cells[4].innerHTML='<button type="button" class="btn sm" onclick="saveLigneEdit('+ligneId+')" style="padding:2px 6px;font-size:11px">OK</button>';
}

function saveLigneEdit(ligneId){
    var desig=document.getElementById('el-d-'+ligneId).value.trim();
    var qte=parseInt(document.getElementById('el-q-'+ligneId).value)||1;
    var pu=parseInt(document.getElementById('el-p-'+ligneId).value)||0;
    if(!desig){ alert('Designation obligatoire'); return; }
    var fd=new FormData();
    fd.append('_token','{{ csrf_token() }}');
    fd.append('_method','PUT');
    fd.append('designation',desig);
    fd.append('quantite',qte);
    fd.append('prix_unitaire',pu);
    fetch('{{ url("parc/pannes/lignes") }}/'+ligneId,{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){ return r.json(); })
    .then(function(data){
        if(data.success){
            var tr=document.querySelector('#s-lignes-body tr[data-ligne-id="'+ligneId+'"]');
            if(tr){
                tr.innerHTML='<td style="padding:5px 8px">'+escH(data.ligne.designation)+'</td>'
                    +'<td style="text-align:center;padding:5px 4px">'+data.ligne.quantite+'</td>'
                    +'<td style="text-align:right;padding:5px 4px">'+formatN(data.ligne.prix_unitaire)+'</td>'
                    +'<td style="text-align:right;padding:5px 4px">'+formatN(data.ligne.montant)+'</td>'
                    +'<td style="text-align:center;padding:5px 4px">'
                    +'<button type="button" class="btn sm" onclick="editLigneIntervention('+ligneId+')" title="Modifier" style="padding:2px 6px;font-size:11px">M</button> '
                    +'<button type="button" class="btn sm ko" onclick="supprimerLigneIntervention('+ligneId+')" title="Supprimer" style="padding:2px 6px;font-size:11px">X</button>'
                    +'</td>';
            }
            recalcTotalLignes();
            // Mettre a jour pannesData
            if(pannesData[_currentPanneId]){
                pannesData[_currentPanneId].cout_reel=data.cout_reel;
                var lignes=pannesData[_currentPanneId].lignes||[];
                for(var i=0;i<lignes.length;i++){
                    if(lignes[i].id==ligneId){ lignes[i]=data.ligne; break; }
                }
            }
        } else { alert(data.message||'Erreur'); }
    }).catch(function(e){ alert('Erreur reseau'); });
}

function supprimerLigneIntervention(ligneId){
    if(!confirm('Supprimer cette ligne ?')) return;
    var fd=new FormData();
    fd.append('_token','{{ csrf_token() }}');
    fd.append('_method','DELETE');
    fetch('{{ url("parc/pannes/lignes") }}/'+ligneId,{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){ return r.json(); })
    .then(function(data){
        if(data.success){
            var tr=document.querySelector('#s-lignes-body tr[data-ligne-id="'+ligneId+'"]');
            if(tr) tr.remove();
            recalcTotalLignes();
            if(pannesData[_currentPanneId]){
                pannesData[_currentPanneId].cout_reel=data.cout_reel;
                pannesData[_currentPanneId].lignes=(pannesData[_currentPanneId].lignes||[]).filter(function(l){return l.id!=ligneId;});
            }
        } else { alert(data.message||'Erreur'); }
    }).catch(function(e){ alert('Erreur reseau'); });
}

/* ── Objectifs par véhicule pour saisie individuelle ── */
var vehObjectifs={!! json_encode($vehicules->mapWithKeys(function($v) {
    $cats = ['ouvrable','ferie','dimanche'];
    $objs = [];
    foreach($cats as $c){ $o = \App\Models\ParametreParc::objectifRecette($v->categorie ?? 'taxi', $c); $objs[$c] = $o > 0 ? $o : ($v->objectif_recette ?? 0); }
    return [$v->id => $objs];
})) !!};

var JOURS_FERIES=@json(\App\Models\JourFerie::pluck('date')->map(fn($d) => \Carbon\Carbon::parse($d)->format('Y-m-d'))->values());
function getTypeJour(dateStr){
    var d=new Date(dateStr+'T12:00:00');
    var day=d.getDay();
    if(day===0) return 'dimanche';
    return JOURS_FERIES.indexOf(dateStr)>=0 ? 'ferie' : 'ouvrable'; // samedi = ouvrable
}

/* ── Recette : un seul comportement pour la saisie (sr) et la modification (r) ──
   La jauge suit la frappe ; le motif et la justification n'apparaissent qu'une fois le montant posé
   (courte pause), sinon chaque chiffre tapé d'un montant correct passe pour un déficit. */
var REC={
    sr:{form:'form-saisie-recette',montant:'sr-recette',pointage:'sr-pointage',date:'sr-date',vehicule:'sr-vehic',mode:'sr-mode',modeWrap:'sr-mode-wrap',motif:'sr-motif',zone:'sr-motif-zone',label:'sr-motif-label',persp:'sr-perspective-zone',perspTxt:'sr-perspective',valid:'sr-validation-zone',suite:'sr-suite',ecart:'sr-ecart-info',ctrl:'sr-ctrl',obs:'sr-obs',err:'sr-erreur'},
    r:{form:'form-recette',montant:'r-montant',pointage:'r-pointage',date:'r-date',vehicule:'r-vehic',mode:'r-mode',modeWrap:'r-mode-wrap',motif:'r-motif',zone:'motif-zone',label:'motif-label',persp:'perspective-zone',perspTxt:'r-perspective',valid:'validation-zone',suite:'r-suite',ecart:'r-ecart-info',ctrl:'r-ctrl',obs:'r-obs',err:'r-erreur'}
};
var MOTIF_REPOS='jour_repos';
function recEl(c,k){ return document.getElementById(c[k]); }
function recF(n){ return Number(n).toLocaleString('fr-FR')+' F'; }
/* Objectif du véhicule pour la date choisie : même règle que le serveur (ouvrable, férié, dimanche) */
function recObjectif(c){
    var o=vehObjectifs[recEl(c,'vehicule').value], d=recEl(c,'date').value||'{{ $dateJour }}';
    return (o&&o[getTypeJour(d)])||0;
}
/* Ce qui manque à l'objectif ; un jour de repos (recette nulle) n'en doit aucun */
function recDeficit(c){
    var m=parseInt(recEl(c,'montant').value,10);
    if(isNaN(m) || (m===0 && recEl(c,'motif').value===MOTIF_REPOS)) return 0;
    return Math.max(0,recObjectif(c)-m);
}
function recJauge(c,pose){
    var v=recEl(c,'montant').value, m=parseInt(v,10)||0, o=recObjectif(c), z=recEl(c,'ecart');
    z.style.display=o>0?'block':'none';
    if(!(o>0)) return;
    var pct=Math.round(m/o*100), coul=(!pose||v==='')?'var(--accent)':(m>=o?'var(--ok)':(pct>=80?'#f59e0b':'var(--ko)'));
    z.innerHTML='<div class="sr-jauge"><i style="width:'+Math.min(100,pct)+'%;background:'+coul+'"></i></div><div class="sr-jauge-txt">'
        +(v===''?'Objectif du jour : '+recF(o):'<strong>'+pct+' %</strong> de l\'objectif · '+(m>o?'+'+recF(m-o):(m===o?'objectif atteint':'manque '+recF(o-m))))+'</div>';
}
function recExiger(sel,oui){
    sel.required=oui;
    if(!oui && sel.classList.contains('f-ko')){
        sel.classList.remove('f-ko'); sel.removeAttribute('aria-invalid');
        var n=sel.nextElementSibling; if(n && n.classList.contains('f-msg')) n.remove();
    }
}
/* Montant posé : couleur de la jauge, mode de remise, motif et justification */
function recPoser(c){
    clearTimeout(c.minuteur);
    recJauge(c,true);
    var v=recEl(c,'montant').value, m=parseInt(v,10)||0, nulle=v!==''&&m===0, o=recObjectif(c);
    var aMotiver=nulle||(m>0&&m<o), d=recDeficit(c);
    recEl(c,'modeWrap').style.display=nulle?'none':'';
    recExiger(recEl(c,'mode'),!nulle);
    recEl(c,'zone').style.display=aMotiver?'block':'none';
    recExiger(recEl(c,'motif'),aMotiver);
    recEl(c,'label').textContent=(nulle?'Motif de la recette nulle':'Motif du déficit')+' *';
    if(nulle && recEl(c,'motif').value===MOTIF_REPOS) recEl(c,'ecart').style.display='none'; // repos : pas d'objectif à atteindre
    recEl(c,'persp').style.display=aMotiver&&!nulle?'block':'none';
    recEl(c,'valid').style.display=d>0?'':'none';
    var ok=document.querySelector('#'+c.form+' input[name="justification_valable"]:checked'), s=recEl(c,'suite');
    s.style.display=aMotiver?'':'none';
    s.textContent=d>0 ? (ok&&ok.value==='1'?'Rien à recouvrer.':recF(d)+' à recouvrer auprès du chauffeur.') : 'Aucun déficit à recouvrer.';
}
function recErreur(c,msg){ var z=recEl(c,'err'); z.textContent=msg||''; z.hidden=!msg; if(msg) z.scrollIntoView({block:'nearest'}); }
function recValider(c){
    recErreur(c,'');
    recPoser(c); // envoi avant la fin de la pause : les champs attendus apparaissent et sont signalés
    return document.getElementById(c.form).reportValidity();
}
function recBrancher(c){
    var m=recEl(c,'montant'); if(!m) return;
    m.addEventListener('input',function(){ recJauge(c,false); clearTimeout(c.minuteur); c.minuteur=setTimeout(function(){ recPoser(c); },700); });
    recEl(c,'motif').addEventListener('change',function(){ recPoser(c); });
    recEl(c,'date').addEventListener('change',function(){ recPoser(c); });
    document.querySelectorAll('#'+c.form+' input[name="justification_valable"]').forEach(function(r){ r.addEventListener('change',function(){ recPoser(c); }); });
    // La molette ne modifie plus un montant sélectionné
    [m,recEl(c,'pointage')].forEach(function(i){ i.addEventListener('wheel',function(){ if(document.activeElement===i) i.blur(); },{passive:true}); });
    document.getElementById(c.form).closest('dialog').addEventListener('close',function(){ clearTimeout(c.minuteur); recErreur(c,''); });
}
/* Saisie refusée par le serveur : la même fenêtre revient avec ce qui avait été saisi */
function recRemettre(c,a){
    if(a.date) recEl(c,'date').value=a.date;
    recEl(c,'montant').value=a.recette||'';
    recEl(c,'pointage').value=a.pointage||'0';
    recEl(c,'mode').value=a.mode_remise||'';
    recEl(c,'motif').value=a.motif_absence||'';
    recEl(c,'perspTxt').value=a.perspective||'';
    recEl(c,'obs').value=a.observations||'';
    recEl(c,'ctrl').value=a.controle_par||'';
    document.querySelectorAll('#'+c.form+' input[name="justification_valable"]').forEach(function(r){ r.checked=r.value===String(a.justification_valable||'0'); });
    recPoser(c);
}
recBrancher(REC.sr); recBrancher(REC.r);

function onVehiculeChange(){
    var vid=document.getElementById('r-vehic').value;
    majChauffeurs(vid,'r-chauff');
    // Auto-sélection si un seul chauffeur
    var sel=document.getElementById('r-chauff');
    if(sel && sel.options.length===2) sel.selectedIndex=1;
    recPoser(REC.r);
}
function validerFormRecette(){ return recValider(REC.r); }

// Grille chauffeurs : toggle expand
function toggleRecette(idx){
    var item=document.getElementById('gc-'+idx);
    if(!item) return;
    // Fermer les autres
    document.querySelectorAll('.gc-item.gc-open').forEach(function(el){
        if(el!==item) el.classList.remove('gc-open');
    });
    item.classList.toggle('gc-open');
}

// Filtre recherche chauffeur (grille recettes)
function filtrerGrilleCh(q){
    q=q.toLowerCase().trim();
    document.querySelectorAll('#gc-list .gc-item').forEach(function(el){
        var nom=el.getAttribute('data-nom')||'';
        el.style.display=(!q||nom.indexOf(q)>-1)?'':'none';
    });
}

// Toggle justification valable / non valable
function toggleJustif(idx){
    var radios=document.querySelectorAll('input[name="justif-'+idx+'"]');
    var val='1';
    radios.forEach(function(r){if(r.checked) val=r.value;});
    var warn=document.getElementById('gc-recouv-warn-'+idx);
    if(warn) warn.style.display=(val==='0')?'':'none';
}

// Grille : toggle perspective + motif selon montant vs objectif
function recetteChange(idx){
    var item=document.getElementById('gc-'+idx);
    if(!item) return;
    var rec=document.getElementById('gr-rec-'+idx);
    var motifWrap=document.getElementById('gc-motif-wrap-'+idx);
    var perspWrap=document.getElementById('gc-persp-wrap-'+idx);
    var modeWrap=document.getElementById('gc-mode-wrap-'+idx);
    var objectif=parseFloat(item.getAttribute('data-objectif'))||0;
    var val=rec?rec.value:'';
    var montant=parseFloat(val)||0;
    var sousObj=(val!=='' && montant<objectif);

    if(modeWrap) modeWrap.style.display=(montant>0)?'':'none';
    if(motifWrap) motifWrap.style.display=sousObj?'':'none';
    if(perspWrap) perspWrap.style.display=(montant>0 && montant<objectif)?'':'none';
}

function validerLigne(idx){
    var item=document.getElementById('gc-'+idx);
    if(!item) return;
    // Bloquer si véhicule pris par un autre chauffeur
    if(item.getAttribute('data-pris')==='1'){alert('Ce véhicule est déjà conduit par un autre chauffeur aujourd\'hui.');return;}
    var vid=item.getAttribute('data-vid');
    var repos=item.getAttribute('data-repos')==='1';
    var objectif=parseFloat(item.getAttribute('data-objectif'))||0;
    var rec=document.getElementById('gr-rec-'+idx);
    var mode=document.getElementById('gr-mode-'+idx);
    var motif=document.getElementById('grille-motif-'+idx);
    var persp=document.getElementById('gr-persp-'+idx);

    var nomEl=item.querySelector('.gc-nom');
    var chauffeur=nomEl?nomEl.textContent.trim():'';
    if(chauffeur==='Sans chauffeur') chauffeur='';

    var montant=parseFloat(rec?rec.value:0)||0;
    if(!repos && rec && rec.value===''){alert('Saisissez le montant de la recette.');return;}
    var ptg=document.getElementById('gr-ptg-'+idx);
    if(!repos && ptg && ptg.value===''){alert('Le pointage (FCFA) est obligatoire.');return;}
    if(!repos && montant>0 && mode && !mode.value){alert('Mode de remise obligatoire.');return;}
    if(!repos && montant<objectif && motif && !motif.value){alert('Recette inférieure à l\'objectif : motif obligatoire.');return;}
    document.getElementById('gi-vehicule').value=vid;
    document.getElementById('gi-chauffeur').value=chauffeur;
    document.getElementById('gi-recette').value=repos?0:montant;
    document.getElementById('gi-pointage').value=ptg?ptg.value||0:0;
    document.getElementById('gi-mode').value=mode?mode.value:'';
    document.getElementById('gi-motif').value=motif?motif.value:'';
    document.getElementById('gi-perspective').value=persp?persp.value:'';
    // Justification valable (radio)
    var justifRadio=item.querySelector('input[name="justif-'+idx+'"]:checked');
    document.getElementById('gi-justif').value=justifRadio?justifRadio.value:'1';
    document.getElementById('gi-repos').value=repos?'1':'0';
    // Motif modification (si recette verrouillée)
    var motifModif=document.getElementById('gr-motif-modif-'+idx);
    document.getElementById('gi-motif-modif').value=motifModif?motifModif.value:'';
    document.getElementById('form-grille-ind').submit();
}

function toggleFinancementPenal(val){
    var w=document.getElementById('pp-financement-wrap');
    var e=w?w.closest('form').querySelector('.emprunt-fields'):null;
    if(w) w.style.display=val==='entreprise'?'block':'none';
    if(e && val!=='entreprise') e.style.display='none';
}
function ouvrirPaiementPenal(penId, chauffeur, solde, debut){
    document.getElementById('pp-date').dataset.min=debut||''; /* pas de paiement avant l'infraction */
    document.getElementById('dlg-pp-titre').textContent='Paiement - '+chauffeur;
    document.getElementById('form-paie-penal').action='{{ url("parc/penalites") }}/'+penId+'/paiement';
    document.getElementById('pp-montant').max=solde;
    document.getElementById('pp-montant').value='';
    document.getElementById('pp-solde-info').textContent='Solde restant : '+solde.toLocaleString('fr-FR')+' F';
    document.getElementById('pp-date').value=new Date().toISOString().slice(0,10);
    document.getElementById('pp-source').value='';
    toggleFinancementPenal('');
    document.getElementById('dlg-paie-penal').showModal();
}

function ouvrirRemboursement(empId, preteur, solde, debut){
    document.getElementById('re-date').dataset.min=debut||''; /* pas de remboursement avant l'emprunt */
    document.getElementById('dlg-re-titre').textContent='Remboursement - '+preteur;
    document.getElementById('form-remb-emprunt').action='{{ url("parc/emprunts") }}/'+empId+'/remboursement';
    document.getElementById('re-montant').max=solde;
    document.getElementById('re-montant').value='';
    document.getElementById('re-solde-info').textContent='Solde restant : '+solde.toLocaleString('fr-FR')+' F';
    document.getElementById('re-date').value=new Date().toISOString().slice(0,10);
    document.getElementById('dlg-remb-emprunt').showModal();
}

function toggleEmpruntFields(selectEl){
    var form=selectEl.closest('form'), emp=selectEl.value==='emprunt';
    form.querySelectorAll('.emprunt-fields').forEach(function(w){ w.style.display=emp?'':'none'; });
    form.querySelectorAll('[data-requis-emprunt]').forEach(function(i){ i.required=emp; });
}

/* Facture de maintenance : lignes saisies dans le formulaire, coût = total */
var _mLignes=[];
function rendreLignesMaint(){
    var tb=document.getElementById('rm-lignes-body'); tb.innerHTML='';
    var total=0;
    _mLignes.forEach(function(l,i){
        var mt=l.q*l.p; total+=mt;
        var tr=document.createElement('tr'); tr.style.borderBottom='1px solid var(--bord)';
        tr.innerHTML='<td style="padding:5px 8px">'+escH(l.d)+'<input type="hidden" name="lignes['+i+'][designation]"><input type="hidden" name="lignes['+i+'][quantite]" value="'+l.q+'"><input type="hidden" name="lignes['+i+'][prix_unitaire]" value="'+l.p+'"></td>'
            +'<td style="text-align:center;padding:5px 4px">'+l.q+'</td><td style="text-align:right;padding:5px 4px">'+formatN(l.p)+'</td>'
            +'<td style="text-align:right;padding:5px 4px">'+formatN(mt)+'</td>'
            +'<td style="text-align:center"><button type="button" class="btn sm ko" onclick="_mLignes.splice('+i+',1);rendreLignesMaint()" style="padding:2px 6px;font-size:11px">X</button></td>';
        tr.querySelector('input[name$="[designation]"]').value=l.d;
        tb.appendChild(tr);
    });
    document.getElementById('rm-lignes-total').textContent=formatN(total);
    document.getElementById('rm-cout').value=total||'';
}
function ajouterLigneMaint(){
    var d=document.getElementById('rml-desig').value.trim(), q=parseInt(document.getElementById('rml-qte').value)||1, p=parseInt(document.getElementById('rml-pu').value)||0;
    if(!d){ alert('Désignation obligatoire'); return; }
    if(p<=0){ alert('Prix unitaire obligatoire'); return; }
    _mLignes.push({d:d,q:q,p:p}); rendreLignesMaint();
    document.getElementById('rml-desig').value=''; document.getElementById('rml-qte').value='1'; document.getElementById('rml-pu').value='';
    document.getElementById('rml-desig').focus();
}
function validerRealisationMaint(){
    if(!_mLignes.length){ alert('Ajoutez au moins une ligne à la facture de maintenance.'); return false; }
    return true;
}
/* Planifier une échéance depuis l'échéancier (véhicule et type pré-remplis) */
function planifierMaint(vehiculeId, type, derniere){
    var f=document.getElementById('form-maint'); f.reset();
    document.getElementById('maint-method').innerHTML='';
    f.action='{{ route("parc.maintenances.store") }}';
    document.getElementById('m-vehic').value=vehiculeId;
    if(type) document.getElementById('m-type').value=type;
    document.getElementById('m-dr').value=derniere||'';
    document.getElementById('m-pe')._manuallySet=false;
    calcProchaineEcheanceCreation();
    document.getElementById('dlg-maint').showModal();
}

function ouvrirVersement(recId, chauffeur, solde, debut){
    document.getElementById('vs-date').dataset.min=debut||''; /* pas de versement avant la recette */
    document.getElementById('dlg-vers-titre').textContent='Versement - '+chauffeur;
    document.getElementById('form-versement').action='{{ url("parc/recouvrements") }}/'+recId+'/versement';
    document.getElementById('vs-montant').max=solde;
    document.getElementById('vs-montant').value='';
    document.getElementById('vs-solde-info').textContent='Solde restant : '+solde.toLocaleString('fr-FR')+' F';
    document.getElementById('vs-date').value=new Date().toISOString().slice(0,10);
    document.getElementById('dlg-versement').showModal();
}

function editRecette(id){
    var d=recettesData[id]; if(!d){alert('Donnees de la recette introuvables (ID '+id+'). Rechargez la page.');return;}
    // Fermer le dialog historique s'il est ouvert (evite superposition)
    var histoDlg=document.getElementById('dlg-histo-recettes');
    if(histoDlg && histoDlg.open) histoDlg.close();
    var estAdmin={{ auth()->user()->estAdmin() ? 'true' : 'false' }};
    var verrouille=!!d.valide_par && !estAdmin;
    document.getElementById('dlg-recette-titre').innerHTML='{!! $icWallet !!} '+(d.valide_par && !estAdmin?'Consulter la recette':'Modifier la recette');
    document.getElementById('form-recette').action='{{ url("parc/recettes") }}/'+id;
    document.getElementById('recette-method').innerHTML='<input type="hidden" name="_method" value="PUT"><input type="hidden" name="edit_recette_id" value="'+id+'">';
    document.getElementById('r-date').value=d.date;
    document.getElementById('r-vehic').value=d.vehicule_id;
    majChauffeurs(d.vehicule_id,'r-chauff',d.chauffeur||'');
    document.getElementById('r-montant').value=d.recette;
    document.getElementById('r-pointage').value=d.pointage||0;
    document.getElementById('r-mode').value=d.mode_remise||'';
    document.getElementById('r-ctrl').value=d.controle_par||'';
    document.getElementById('r-obs').value=d.observations||'';
    // Motif : s'assurer que la valeur stockee est selectionnable
    var motifSel=document.getElementById('r-motif');
    var motifVal=d.motif_absence||'';
    if(motifVal){
        var motifExiste=false;
        for(var i=0;i<motifSel.options.length;i++){if(motifSel.options[i].value===motifVal){motifExiste=true;break;}}
        if(!motifExiste){
            var opt=document.createElement('option');opt.value=motifVal;opt.textContent=motifVal;
            motifSel.appendChild(opt);
        }
    }
    motifSel.value=motifVal;
    if(document.getElementById('r-perspective'))document.getElementById('r-perspective').value=d.perspective||'';
    // Validation gestionnaire
    document.querySelectorAll('#form-recette input[name="justification_valable"]').forEach(function(r){r.checked=(r.value===(d.justification_valable?'1':'0'))});
    recPoser(REC.r);
    // Verrouiller si deja valide
    var champs=document.querySelectorAll('#form-recette input:not([type="hidden"]),#form-recette select,#form-recette textarea');
    champs.forEach(function(el){el.disabled=verrouille});
    var btnSubmit=document.getElementById('r-btn-submit');
    if(btnSubmit) btnSubmit.style.display=verrouille?'none':'';
    document.getElementById('dlg-recette').showModal();
}
function ouvrirHistoRecettes(){
    try{
        var dlg=document.getElementById('dlg-histo-recettes');
        if(!dlg){console.error('Dialog dlg-histo-recettes introuvable');return;}
        filtrerHistoMois();
        dlg.showModal();
    }catch(e){console.error('Erreur ouverture historique recettes:',e);}
}
function filtrerHistoMois(){ filtrerListe('tbl-histo-recettes'); }
function ouvrirSaisieIndiv(){
    try{
        resetRecetteForm();
        var dlg=document.getElementById('dlg-recette');
        if(!dlg){console.error('Dialog dlg-recette introuvable');return;}
        dlg.showModal();
    }catch(e){console.error('Erreur ouverture saisie individuelle:',e);}
}
function onRDateChange(){
    var d=document.getElementById('r-date');
    var hier='{{ $dateJour }}';
    var retro=document.getElementById('r-date-retro');
    if(d.value && d.value < hier){
        d.style.borderColor='#f59e0b';d.style.background='#fffbeb';
        if(retro) retro.style.display='';
    } else {
        d.style.borderColor='';d.style.background='';
        if(retro) retro.style.display='none';
    }
}
function resetRecetteForm(){
    document.getElementById('dlg-recette-titre').innerHTML='{!! $icWallet !!} Nouvelle recette';
    document.getElementById('form-recette').action='{{ route("parc.recettes.store") }}';
    document.getElementById('recette-method').innerHTML='';
    document.getElementById('form-recette').reset();
    // Retirer les options de motif ajoutees dynamiquement
    var motifSel=document.getElementById('r-motif');
    var motifCodes=@json($motifsAbsence->pluck('code')->toArray());
    for(var i=motifSel.options.length-1;i>=0;i--){
        var v=motifSel.options[i].value;
        if(v!=='' && motifCodes.indexOf(v)===-1 && !motifSel.options[i].dataset.ajout && !motifSel.options[i].dataset.ajoutee) motifSel.remove(i);
    }
    document.getElementById('r-date').value='{{ $dateJour }}';
    document.getElementById('r-date').style.borderColor='';
    document.getElementById('r-date').style.background='';
    var retro=document.getElementById('r-date-retro');
    if(retro) retro.style.display='none';
    var champs=document.querySelectorAll('#form-recette input:not([type="hidden"]),#form-recette select,#form-recette textarea');
    champs.forEach(function(el){el.disabled=false});
    var btnSubmit=document.getElementById('r-btn-submit');
    if(btnSubmit) btnSubmit.style.display='';
    // Init vehicule -> chauffeur + objectif
    onVehiculeChange();
}
// Après un refus du serveur : rouvrir la fenêtre d'origine, saisie conservée
@php $recRefusee = $errors->any() && session()->hasOldInput('pointage') && session()->hasOldInput('recette'); @endphp
var recAncien=@json($recRefusee ? collect(session()->getOldInput())->except(['_token', '_method']) : null);
if(recAncien) document.addEventListener('DOMContentLoaded',function(){
    var a=recAncien, sel=document.getElementById('sr-chauff'), c=REC.r;
    var connu=sel && [].some.call(sel.options,function(o){ return o.value && o.value===a.chauffeur; });
    if(a.saisie==='sr' && connu){ c=REC.sr; srChoisir(a.chauffeur); }
    else if(a.edit_recette_id && recettesData[a.edit_recette_id]){ editRecette(a.edit_recette_id); }
    else { resetRecetteForm(); document.getElementById('dlg-recette').showModal(); }
    if(c===REC.r && a.vehicule_id){ document.getElementById('r-vehic').value=a.vehicule_id; majChauffeurs(a.vehicule_id,'r-chauff',a.chauffeur||''); }
    recRemettre(c,a);
    recErreur(c,@json($errors->first()));
});

/* ── Nouveau formulaire saisie recette (remplace la grille) ── */
function onSrDateChange(){
    // Quand la date change, informer visuellement que la saisie est pour une date differente
    var dateInput=document.getElementById('sr-date');
    var today=new Date().toISOString().split('T')[0];
    var hier=new Date(Date.now()-86400000).toISOString().split('T')[0];
    if(dateInput.value && dateInput.value < hier){
        dateInput.style.borderColor='#f59e0b';
        dateInput.style.background='#fffbeb';
    } else {
        dateInput.style.borderColor='';
        dateInput.style.background='';
    }
    srEntete();
}
/* Choix d'un chauffeur (carte ou liste) : le formulaire s'ouvre sur lui, la recette prend le focus */
function srChoisir(nom){
    var sel=document.getElementById('sr-chauff'); if(!sel) return;
    sel.value=nom||'';
    onSrChauffeurChange();
    var dlg=document.getElementById('dlg-sr');
    if(nom && dlg){ if(!dlg.open) dlg.showModal(); var r=document.getElementById('sr-recette'); if(r) r.focus(); }
}
function srFermer(){
    var dlg=document.getElementById('dlg-sr'); if(dlg && dlg.open) dlg.close();
    srChoisir('');
}
function onSrChauffeurChange(){
    var sel=document.getElementById('sr-chauff');
    var form=document.getElementById('form-saisie-recette');
    if(form) form.classList.toggle('choisi', !!sel.value);
    document.querySelectorAll('.sr-carte').forEach(function(c){ c.classList.toggle('actif', c.dataset.nom===sel.value); });
    var opt=sel.options[sel.selectedIndex];
    var vid=opt?opt.getAttribute('data-vid'):'';
    var vimmat=opt?opt.getAttribute('data-vimmat'):'';
    document.getElementById('sr-vehic').value=vid;
    document.getElementById('sr-vehic-label').value=vimmat||'';
    srEntete();
    // Reset recette + ecart
    document.getElementById('sr-recette').value='';
    document.getElementById('sr-pointage').value='0';
    document.getElementById('sr-mode').value='';
    document.getElementById('sr-obs').value='';
    document.getElementById('sr-motif').value='';
    document.getElementById('sr-perspective').value='';
    document.querySelectorAll('#form-saisie-recette input[name="justification_valable"]').forEach(function(r){ r.checked=r.value==='0'; });
    recErreur(REC.sr, sel.value && !vid ? 'Aucun véhicule affecté à ce chauffeur : affectez-le depuis l\'onglet Chauffeurs.' : '');
    recPoser(REC.sr);
}
/* En-tête : chauffeur, véhicule et objectif de la date choisie */
function srEntete(){
    var sel=document.getElementById('sr-chauff'), opt=sel.options[sel.selectedIndex];
    var objectif=recObjectif(REC.sr), immat=document.getElementById('sr-vehic-label').value;
    var repos=opt && opt.getAttribute('data-repos')==='1' && document.getElementById('sr-date').value==='{{ $dateJour }}';
    document.getElementById('sr-objectif-info').style.display=sel.value?'flex':'none';
    document.getElementById('sr-nom').textContent=sel.value;
    document.getElementById('sr-obj-label').textContent=(immat?immat+' · ':'')+(repos?'jour de repos prévu':(objectif>0?'objectif '+recF(objectif):'sans objectif'));
}

function validerFormSaisie(){
    if(!document.getElementById('sr-vehic').value){ recErreur(REC.sr,'Aucun véhicule affecté à ce chauffeur : affectez-le depuis l\'onglet Chauffeurs.'); return false; }
    if(!recValider(REC.sr)) return false;
    // Après l'enregistrement, la saisie s'ouvre sur le chauffeur suivant
    try{ sessionStorage.setItem('sr-suivant','1'); }catch(e){}
    return true;
}
/* Enchaînement : au retour de l'enregistrement, ouvrir le premier chauffeur encore en attente
   (après fermeture du récapitulatif s'il s'affiche) */
document.addEventListener('DOMContentLoaded',function(){
    var suivant=false; try{ suivant=sessionStorage.getItem('sr-suivant')==='1'; sessionStorage.removeItem('sr-suivant'); }catch(e){}
    var premiere=document.querySelector('.sr-carte'); if(!suivant || !premiere || recAncien) return;
    var dlg=document.getElementById('dlg-resume-recette');
    var ouvrir=function(){ srChoisir(premiere.dataset.nom); };
    // Le récapitulatif s'ouvre juste après : on attend qu'il soit refermé
    setTimeout(function(){ if(dlg && dlg.open) dlg.addEventListener('close', ouvrir, {once:true}); else ouvrir(); }, 60);
});

/* ── Resume dialog auto-show ── */
@if(session('resume_recette'))
document.addEventListener('DOMContentLoaded',function(){
    var d=@json(session('resume_recette'));
    document.getElementById('res-header-sub').textContent=d.chauffeur+' - '+d.vehicule;
    document.getElementById('res-chauffeur').textContent=d.chauffeur;
    document.getElementById('res-vehicule').textContent=d.vehicule;
    document.getElementById('res-date').textContent=d.date;
    document.getElementById('res-montant').textContent=parseInt(d.montant).toLocaleString('fr-FR')+' FCFA';
    document.getElementById('res-objectif').textContent=parseInt(d.objectif).toLocaleString('fr-FR')+' F';
    var ecart=parseInt(d.ecart);
    var resEcart=document.getElementById('res-ecart');
    resEcart.textContent=(ecart>=0?'+':'')+ecart.toLocaleString('fr-FR')+' F';
    resEcart.style.color=ecart>=0?'var(--ok)':'var(--ko)';
    var resStatut=document.getElementById('res-statut');
    // La décision (justifié ou à recouvrer) est prise dans le formulaire : ici, son résultat
    var pastille=document.createElement('span');
    pastille.className='pill '+(d.ton||'p-ok'); pastille.textContent=d.statut;
    resStatut.replaceChildren(pastille);
    document.getElementById('dlg-resume-recette').showModal();
});
@endif

function editMaint(id){
    var d=maintData[id]; if(!d)return;
    document.getElementById('dlg-maint-titre').innerHTML='{!! $icCalCheck !!} Modifier l\'échéance';
    document.getElementById('form-maint').action='{{ url("parc/maintenances") }}/'+id;
    document.getElementById('maint-method').innerHTML='<input type="hidden" name="_method" value="PUT">';
    document.getElementById('m-vehic').value=d.vehicule_id;
    document.getElementById('m-type').value=d.type_echeance;
    document.getElementById('m-dr').value=d.derniere_realisation||'';
    var pe=document.getElementById('m-pe');pe.value=d.prochaine_echeance||'';pe._manuallySet=!!d.prochaine_echeance;
    document.getElementById('m-obs').value=d.observations||'';
    Lieu.remplir('dlg-maint', d.loc);
    document.getElementById('dlg-maint').showModal();
}

function realiserMaint(id){
    var d=maintData[id]; if(!d)return;
    pjPhotoDeja('dlg-realiser-maint', d.a_photo);
    document.getElementById('form-realiser-maint').action='{{ url("parc/maintenances") }}/'+id+'/realiser';
    document.getElementById('rm-info-vehic').textContent=d.vehicule_label||'?';
    document.getElementById('rm-info-type').textContent=d.type_label||d.type_echeance;
    document.getElementById('rm-info-echeance').textContent='Échéance prévue : '+(d.prochaine_echeance?dateCourte(d.prochaine_echeance):'non définie');
    document.getElementById('rm-type-code').value=d.type_echeance;
    var today=new Date().toISOString().slice(0,10);
    document.getElementById('rm-date').value=today;
    _mLignes=[]; rendreLignesMaint();
    var fin=document.querySelector('#form-realiser-maint select[name="source_financement"]'); fin.value='entreprise'; toggleEmpruntFields(fin);
    document.getElementById('rm-prest').value='';
    document.getElementById('rm-obs').value='';
    // Auto-suggérer prochaine échéance depuis date_realisation + intervalle du type
    calcProchaineEcheanceRealisation(d.type_echeance, today);
    Lieu.remplir('dlg-realiser-maint', d.loc);
    document.getElementById('dlg-realiser-maint').showModal();
}

function calcProchaineEcheanceRealisation(typeCode, dateReal){
    var jours=maintIntervalles[typeCode]||180;
    if(dateReal){
        var next=new Date(dateReal); next.setDate(next.getDate()+jours);
        document.getElementById('rm-pe-suivante').value=next.toISOString().slice(0,10);
    }
}

function calcProchaineEcheanceCreation(){
    var type=document.getElementById('m-type').value;
    var dr=document.getElementById('m-dr').value;
    var pe=document.getElementById('m-pe');
    if(dr && type && !pe._manuallySet){
        var jours=maintIntervalles[type]||180;
        var next=new Date(dr); next.setDate(next.getDate()+jours);
        pe.value=next.toISOString().slice(0,10);
    }
}

function editPenal(id){
    var d=penalData[id]; if(!d)return;
    document.getElementById('dlg-penal-titre').innerHTML='{!! $icAlert !!} Modifier la déclaration';
    document.getElementById('form-penal').action='{{ url("parc/penalites") }}/'+id;
    document.getElementById('penal-method').innerHTML='<input type="hidden" name="_method" value="PUT">';
    document.getElementById('pe-vehic').value=d.vehicule_id;
    majChauffeurs(d.vehicule_id,'pe-chauff',d.chauffeur||'');
    document.getElementById('pe-date').value=d.date_infraction;
    document.getElementById('pe-type').value=d.type;
    Lieu.remplir('dlg-penal', d.loc || (d.lieu ? {commune: d.lieu} : null));
    document.getElementById('pe-desc').value=d.description||'';
    document.getElementById('pe-mont').value=d.montant;
    document.getElementById('pe-statut').value=d.statut||'non_payee';
    document.getElementById('pe-dpay').value=d.date_paiement||'';
    document.getElementById('pe-obs').value=d.observations||'';
    document.getElementById('dlg-penal').showModal();
}

/* Lieu d'une opération : fenêtre dédiée, disponible même une fois l'opération clôturée */
function confirmerLieu(type, id, retour){
    var src = {panne: pannesData, maintenance: maintData, penalite: penalData}[type], d = src && src[id]; if (!d) return;
    var lib = {panne: 'Panne', maintenance: 'Maintenance', penalite: 'Pénalité'}[type];
    var date = d.date_declaration || d.date_infraction || d.prochaine_echeance || '';
    document.getElementById('form-lieu').action = '{{ url("parc/lieu") }}/' + type + '/' + id;
    document.getElementById('lieu-retour').value = retour || '';
    document.getElementById('dlg-lieu-titre').textContent = 'Lieu de la ' + lib.toLowerCase();
    document.getElementById('lieu-op').textContent = [lib, vLabels[d.vehicule_id] || '', date ? date.split('-').reverse().join('/') : '', d.type_label || d.description || ''].filter(Boolean).join(' · ');
    var sel = document.querySelector('#dlg-lieu [data-l="commune"]');
    if (sel) sel.required = type === 'penalite';
    Lieu.remplir('dlg-lieu', d.loc || (d.lieu ? {commune: d.lieu} : null));
    document.getElementById('dlg-lieu').showModal();
}
function statuerPenal(id){
    var d=penalData[id]; if(!d)return;
    var vLabel=vLabels[d.vehicule_id]||'?';
    document.getElementById('form-statuer-penal').action='{{ url("parc/penalites") }}/'+id;
    document.getElementById('sp-vehic').value=d.vehicule_id;
    document.getElementById('sp-date').value=d.date_infraction;
    document.getElementById('sp-type').value=d.type;
    document.getElementById('sp-chauff').value=d.chauffeur||'';
    document.getElementById('sp-lieu').value=d.lieu||'';
    document.getElementById('sp-desc').value=d.description||'';
    document.getElementById('sp-mont').value=d.montant;
    document.getElementById('sp-info-vehic').textContent=vLabel;
    document.getElementById('sp-info-date').textContent=d.date_infraction;
    var typeLabels=@json($typesPenalite->pluck('libelle','code'));
    document.getElementById('sp-info-type').textContent=typeLabels[d.type]||d.type;
    document.getElementById('sp-info-desc').textContent=d.description||'';
    document.getElementById('sp-info-mont').textContent=new Intl.NumberFormat('fr-FR').format(d.montant);
    document.getElementById('sp-statut').value=d.statut;
    document.getElementById('sp-dpay').value=d.date_paiement||'';
    document.getElementById('sp-obs').value=d.observations||'';
    Lieu.remplir('dlg-statuer-penal', d.loc || (d.lieu ? {commune: d.lieu} : null));
    document.getElementById('dlg-statuer-penal').showModal();
}

/* Statut chauffeur : saisi à l'entrée, puis changé uniquement par l'action dédiée (historisée) */
function chStatutMode(id, d){
    var bloc=document.getElementById('ch-statut-bloc'), info=document.getElementById('ch-statut-info'), sel=document.getElementById('ch-statut');
    if(!bloc)return;
    bloc.style.display=id?'none':''; sel.disabled=!!id; info.style.display=id?'':'none';
    if(id&&d){var p=document.getElementById('ch-statut-pill');p.className='pill '+(d.statut==='actif'?'p-ok':'p-gris');p.textContent=d.statut==='actif'?'Actif':'Inactif';
        var l=document.getElementById('ch-statut-lien');if(l){l.dataset.id=id;l.hidden={{ $estDG ? 'true' : 'false' }};}}
}
function changerStatutChauffeur(id){
    var d=chauffeurData[id], dlg=document.getElementById('dlg-statut-chauffeur'); if(!d||!dlg)return;
    var f=document.getElementById('form-statut-chauffeur'); f.reset();
    f.action='{{ url("parc/chauffeurs") }}/'+id+'/statut';
    var fin=d.statut==='actif';
    dlg.dataset.fin=fin?'1':'';
    document.getElementById('cs-statut').value=fin?'inactif':'actif';
    document.getElementById('cs-titre').textContent=fin?'Fin d’activité du chauffeur':'Remettre le chauffeur en activité';
    document.getElementById('cs-nom').textContent=((d.prenom||'')+' '+(d.nom||'')).trim();
    var a=document.getElementById('cs-actuel'); a.className='pill '+(fin?'p-ok':'p-gris'); a.textContent=fin?'Actif':'Inactif';
    document.getElementById('cs-fin').style.display=fin?'':'none';
    document.getElementById('cs-retour').style.display=fin?'none':'';
    var auj=new Date(Date.now()-new Date().getTimezoneOffset()*60000).toISOString().slice(0,10);
    var d1=document.getElementById('cs-date'), d2=document.getElementById('cs-date2');
    d1.value=auj; d2.value=auj; d1.disabled=!fin; d2.disabled=fin; d2.name=fin?'':'date_effet'; d2.required=!fin;
    var mt=document.getElementById('cs-motif-type'); mt.disabled=!fin; mt.required=fin; mt.value='contrat_resilie'; mt.dispatchEvent(new Event('change'));
    var vs=document.getElementById('cs-vehic'); vs.disabled=!fin; vs.innerHTML='';
    var aff=d.affectations||[];
    vs.add(new Option(aff.length?'— Aucun en particulier —':'— Aucun véhicule affecté —',''));
    aff.forEach(function(x){vs.add(new Option(x.immat+' ('+x.role+')',x.id));});
    var autres=Object.keys(vehiculesData).filter(function(k){return !aff.some(function(x){return x.id==k});});
    if(autres.length){var g=document.createElement('optgroup');g.label='Autres véhicules';autres.forEach(function(k){g.appendChild(new Option(vehiculesData[k].immatriculation,k));});vs.appendChild(g);}
    var princ=aff.filter(function(x){return x.role==='principal'})[0]||aff[0]; if(princ)vs.value=princ.id;
    var al=document.getElementById('cs-alerte');
    al.hidden=!(fin&&aff.length); al.textContent=fin&&aff.length?'Ses affectations seront clôturées : '+aff.map(function(x){return x.immat+' ('+x.role+')'}).join(', ')+'. Il ne sera plus proposé à la saisie des recettes.':'';
    document.getElementById('cs-valider').textContent=fin?'Passer en inactif':'Remettre en activité';
    document.getElementById('cs-valider').classList.toggle('danger',fin);
    csMaj(); dlg.showModal();
}
function csMaj(){
    var fin=document.getElementById('dlg-statut-chauffeur').dataset.fin==='1', t=document.getElementById('cs-motif-type').value, m=document.getElementById('cs-motif');
    var req=fin&&t==='autre'; m.required=req;
    document.getElementById('cs-motif-lib').innerHTML=fin?(req?'Précisez le motif <span class="req">*</span>':'Précisions'):'Observations';
    m.placeholder=fin?'Ex. : résiliation notifiée le…, véhicule restitué au propriétaire…':'Ex. : nouveau contrat signé le…';
}
function editChauffeur(id){
    var d=chauffeurData[id]; if(!d)return;
    document.getElementById('dlg-chauffeur-titre').innerHTML='{!! $icUser !!} Modifier le chauffeur';
    document.getElementById('form-chauffeur').action='{{ url("parc/chauffeurs") }}/'+id;
    document.getElementById('chauffeur-method').innerHTML='<input type="hidden" name="_method" value="PUT">';
    document.getElementById('ch-prenom').value=d.prenom||'';
    document.getElementById('ch-nom').value=d.nom||'';
    document.getElementById('ch-permis').value=d.numero_permis||'';
    document.getElementById('ch-tel').value=d.telephone||'';
    document.getElementById('ch-statut').value=d.statut||'actif';
    chStatutMode(id, d);
    document.getElementById('ch-obs').value=d.observations||'';
    document.getElementById('dlg-chauffeur').showModal();
}

function affecterChauffeur(id){
    document.getElementById('af-chauffeur').value=id;
    var nom='';
    var d=chauffeurData[id]; if(d) nom=(d.prenom||'')+' '+(d.nom||'');
    document.getElementById('af-nom-chauffeur').textContent=nom.trim()||'Chauffeur #'+id;
    document.getElementById('dlg-affectation').showModal();
}

/* Aides communes aux fiches véhicule et chauffeur */
function ficheFmt(n){return new Intl.NumberFormat('fr-FR').format(n||0)}
function ficheEsc(t){return String(t==null?'':t).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function ficheEtat(niv,txt){return '<span class="fv-etat '+niv+'">'+ficheEsc(txt)+'</span>'}
function ficheTd(v,num,cls){return '<td class="'+(num?'n ':'')+(cls||'')+'">'+v+'</td>'}
function ficheTable(pref,id,vis,entetes,lignes,vide,note){
    var t='<div id="'+pref+'-pan-'+id+'" class="fv-panel"'+(vis?'':' style="display:none"')+'>';
    if(note) t+='<p class="fv-note">'+note+'</p>';
    if(!lignes.length) return t+'<p class="fv-vide">'+vide+'</p></div>';
    return t+'<div class="fv-table"><table><thead><tr>'+entetes.map(function(e){return '<th'+(e.charAt(0)==='>'?' class="n"':'')+'>'+e.replace(/^>/,'')+'</th>'}).join('')+'</tr></thead><tbody>'
      +lignes.join('')+'</tbody></table></div></div>';
}
function ficheOnglets(pref,fn,onglets){
    return '<div class="fv-onglets">'+onglets.map(function(o,i){return '<button type="button" data-sans-icone id="'+pref+'-btn-'+o[0]+'" class="'+(i===0?'actif':'')+'" onclick="'+fn+'(\''+o[0]+'\')">'+o[1]+(o[2]?' <span>'+o[2]+'</span>':'')+'</button>'}).join('')+'</div>';
}
function ficheBasculer(zone,pref,nom){
    document.querySelectorAll('#'+zone+' .fv-panel').forEach(function(p){p.style.display=(p.id===pref+'-pan-'+nom?'':'none')});
    document.querySelectorAll('#'+zone+' .fv-onglets button').forEach(function(b){b.classList.toggle('actif',b.id===pref+'-btn-'+nom)});
    var o=document.getElementById(pref+'-btn-'+nom); if(o) o.scrollIntoView({block:'nearest',behavior:'smooth'});
}
function ficheSignaux(sig,fn){
    return '<div class="fv-sig">'+(sig.length?sig.map(function(x){return '<a href="#" class="'+x[0]+'" onclick="'+fn+'(\''+x[1]+'\');return false">'+x[2]+'</a>'}).join('')
        :'<span class="ok">Rien à signaler</span>')+'</div>';
}
var FICHE_PANNE={declaree:'ko',en_diagnostic:'warn',en_intervention:'warn',cloturee:'ok'};
var FICHE_PENALITE={non_payee:'ko',en_cours:'warn',payee:'ok',contestee:'mut'};
var FICHE_RECOUV={actif:['warn','En cours'],solde:['ok','Soldé'],leve:['bleu','Levé'],annule:['mut','Annulé']};
function ficheVehicule(vehiculeId){
    var dlg=document.getElementById('dlg-fiche');
    var contenu=document.getElementById('fiche-contenu');
    contenu.innerHTML='<p style="text-align:center;color:var(--gris)">Chargement…</p>';
    dlg.showModal();
    var fmt=ficheFmt, esc=ficheEsc, etat=ficheEtat, td=ficheTd;
    var table=function(){return ficheTable.apply(null,['fv'].concat([].slice.call(arguments)))};
    fetch('{{ url("parc/vehicules") }}/'+vehiculeId+'/fiche?exercice={{ $exercice }}&du={{ $exDebut?->toDateString() }}&au={{ $exFin?->toDateString() }}')
        .then(function(r){return r.json()})
        .then(function(d){
            var h='';
            /* Identité : une ligne de titre, une ligne de détails */
            var stNiv=d.statut==='en_service'?'ok':(d.statut==='immobilise'?'warn':'ko');
            h+='<div class="fv-tete"><div class="fv-immat">'+esc(d.immatriculation)+'</div>'
              +'<span class="cat-pill cat-'+d.categorie+'">'+esc(d.categorie_label)+'</span>'+etat(stNiv,d.statut_label)+'</div>';
            var det=[esc((d.marque||'')+' '+(d.modele||'')).trim()];
            if(d.kilometrage) det.push(fmt(d.kilometrage)+' km');
            if(d.date_mise_en_service) det.push('en service depuis le '+d.date_mise_en_service);
            if(d.objectif_recette) det.push('objectif '+fmt(d.objectif_recette)+' F / jour');
            h+='<div class="fv-det">'+det.filter(Boolean).join(' · ')+'</div>';
            var ch=(d.chauffeurs_actifs||[]).map(function(c){return '<b>'+esc(c.nom)+'</b> <span>'+esc(c.role.toLowerCase())+(c.telephone?', '+esc(c.telephone):'')+'</span>'});
            h+='<div class="fv-det">Chauffeur'+(ch.length>1?'s':'')+' : '+(ch.length?ch.join(' · '):'<span>aucun affecté</span>')+'</div>';
            if(d.observations) h+='<div class="fv-obs">'+esc(d.observations)+'</div>';

            /* Performance de la période : une ligne de mesures, la couleur sur les valeurs seulement */
            var taux=d.taux_recette||0, tNiv=taux>=100?'ok':(taux>=80?'warn':'ko');
            var depenses=(d.cout_pannes_periode||0)+(d.maintenance_mois||0);
            h+='<div class="fv-perf-t">Performance <span>'+esc(d.periode)+'</span></div>';
            h+='<div class="fv-perf">';
            h+='<div><b>'+fmt(d.recette_mois_avec_recouv)+' F</b><span>recette'+(d.recouvrement_mois?' dont '+fmt(d.recouvrement_mois)+' F recouvrés':'')+'</span></div>';
            h+='<div><b class="'+(d.objectif_mois?tNiv:'')+'">'+(d.objectif_mois?taux+' %':'—')+'</b><span>de l\'objectif'+(d.objectif_mois?' ('+fmt(d.objectif_mois)+' F)':'')+'</span>'
              +(d.objectif_mois?'<i class="fv-barre"><i class="'+tNiv+'" style="width:'+Math.min(100,taux)+'%"></i></i>':'')+'</div>';
            h+='<div><b>'+d.nb_jours+'</b><span>jour'+(d.nb_jours>1?'s':'')+' saisi'+(d.nb_jours>1?'s':'')+(d.nb_jours?', '+fmt(Math.round(d.recette_mois/d.nb_jours))+' F / jour':'')+'</span></div>';
            h+='<div><b>'+fmt(d.pointage_mois)+' F</b><span>pointage</span></div>';
            h+='<div><b>'+fmt(depenses)+' F</b><span>dépenses'+(depenses?' (pannes '+fmt(d.cout_pannes_periode)+', entretiens '+fmt(d.maintenance_mois)+')':'')+'</span></div>';
            h+='</div>';

            /* À surveiller : seulement ce qui demande une action, chaque point ouvre son onglet */
            var sig=[];
            if(d.pannes_ouvertes) sig.push(['ko','pannes',d.pannes_ouvertes+' panne'+(d.pannes_ouvertes>1?'s':'')+' en cours']);
            if(d.echeances_retard) sig.push(['ko','maintenance',d.echeances_retard+' entretien'+(d.echeances_retard>1?'s':'')+' en retard']);
            if(d.penalites_impayees) sig.push(['warn','penalites',d.penalites_impayees+' pénalité'+(d.penalites_impayees>1?'s':'')+' à solder ('+fmt(d.penalites_montant)+' F)']);
            if(d.solde_recouvrement) sig.push(['warn','recouvrements',fmt(d.solde_recouvrement)+' F à recouvrer']);
            h+=ficheSignaux(sig,'fvTab');

            /* Détail en onglets soulignés, avec leur nombre de lignes */
            var onglets=[['recettes','Recettes',(d.recettes_historique||[]).length],['pannes','Pannes',(d.pannes||[]).length],['maintenance','Entretiens',(d.maintenances||[]).length],
                ['penalites','Pénalités',(d.penalites||[]).length],['recouvrements','Recouvrements',(d.recouvrements||[]).length]];
            if((d.chauffeurs_passes||[]).length) onglets.push(['chauffeurs','Anciens chauffeurs',d.chauffeurs_passes.length]);
            h+=ficheOnglets('fv','fvTab',onglets);

            h+=table('recettes',true,['Date','Chauffeur','>Recette','>Objectif','>Écart','>Pointage','Motif'],
                (d.recettes_historique||[]).map(function(r){return '<tr>'+td(r.date)+td(esc(r.chauffeur))+td(fmt(r.recette),1)+td(fmt(r.objectif),1)
                    +td((r.ecart>0?'+':'')+fmt(r.ecart),1,r.ecart<0?'ko':(r.ecart>0?'ok':'mut'))+td(r.pointage?fmt(r.pointage):'—',1,r.pointage?'':'mut')+td(esc(r.motif||''),0,'mut')+'</tr>'}),
                'Aucune recette enregistrée.', d.recettes_hors_periode&&(d.recettes_historique||[]).length?'Aucune recette sur la période : dernières saisies.':'');

            var pNiv=FICHE_PANNE;
            h+=table('pannes',false,['Date','Description','Urgence','>Coût','Statut'],
                (d.pannes||[]).map(function(p){return '<tr>'+td(p.date)+td(esc(p.description))+td(esc(p.urgence?p.urgence.charAt(0).toUpperCase()+p.urgence.slice(1):'—'),0,'mut')
                    +td(p.cout?fmt(p.cout):'—',1,p.cout?'':'mut')+td(etat(pNiv[p.statut]||'mut',p.statut_label))+'</tr>'}),'Aucune panne.');

            h+=table('maintenance',false,['Entretien','Dernière réalisation','Prochaine échéance','>Coût','Statut'],
                (d.maintenances||[]).map(function(m){
                    var st=m.statut==='realisee'?etat('ok','Réalisée'):(m.retard?etat('ko','En retard'):etat('bleu','Planifiée'));
                    return '<tr>'+td(esc(m.type))+td(m.derniere_realisation,0,'mut')+td(m.echeance,0,m.retard?'ko':'')+td(m.cout?fmt(m.cout):'—',1,m.cout?'':'mut')+td(st)+'</tr>'}),'Aucun entretien planifié.');

            var peNiv=FICHE_PENALITE;
            h+=table('penalites',false,['Date','Infraction','Chauffeur','>Montant','Statut'],
                (d.penalites||[]).map(function(p){return '<tr>'+td(p.date)+td(esc(p.type))+td(esc(p.chauffeur))+td(fmt(p.montant),1)+td(etat(peNiv[p.statut]||'mut',p.statut_label))+'</tr>'}),'Aucune pénalité.');

            var rcLib=FICHE_RECOUV;
            h+=table('recouvrements',false,['Date','Chauffeur','>Déficit','>Recouvré','>Reste','Statut'],
                (d.recouvrements||[]).map(function(rc){var l=rcLib[rc.statut]||['mut',rc.statut];
                    return '<tr>'+td(rc.date)+td(esc(rc.chauffeur))+td(fmt(rc.deficit),1)+td(fmt(rc.recouvre),1)+td(rc.solde&&rc.statut==='actif'?fmt(rc.solde):'—',1,rc.solde&&rc.statut==='actif'?'ko':'mut')+td(etat(l[0],l[1]))+'</tr>'}),'Aucun recouvrement.');

            if((d.chauffeurs_passes||[]).length) h+=table('chauffeurs',false,['Chauffeur','Rôle'],
                d.chauffeurs_passes.map(function(c){return '<tr>'+td(esc(c.nom))+td(esc(c.role),0,'mut')+'</tr>'}),'');

            contenu.innerHTML=h;
        })
        .catch(function(){contenu.innerHTML='<p style="color:var(--ko)">Erreur de chargement.</p>'});
}

function ficheChauffeur(chauffeurId){
    var dlg=document.getElementById('dlg-fiche-ch');
    var contenu=document.getElementById('fiche-ch-contenu');
    contenu.innerHTML='<p style="text-align:center;color:var(--gris)">Chargement…</p>';
    dlg.showModal();
    var fmt=ficheFmt, esc=ficheEsc, etat=ficheEtat, td=ficheTd;
    var table=function(){return ficheTable.apply(null,['fc'].concat([].slice.call(arguments)))};
    fetch('{{ url("parc/chauffeurs") }}/'+chauffeurId+'/fiche?exercice={{ $exercice }}&du={{ $exDebut?->toDateString() }}&au={{ $exFin?->toDateString() }}')
        .then(function(r){return r.json()})
        .then(function(d){
            var h='';
            /* Identité */
            var actif=d.statut==='actif';
            h+='<div class="fv-tete"><div class="fv-immat">'+esc(d.nom)+'</div>'+etat(actif?'ok':'mut',actif?'Actif':(d.statut.charAt(0).toUpperCase()+d.statut.slice(1)))+'</div>';
            var det=[];
            if(d.telephone) det.push(esc(d.telephone));
            if(d.permis) det.push('permis '+esc(d.permis));
            if(d.date_embauche) det.push('chauffeur depuis le '+d.date_embauche);
            if(det.length) h+='<div class="fv-det">'+det.join(' · ')+'</div>';
            var ve=(d.vehicules_actifs||[]).map(function(v){return '<b>'+esc(v.immatriculation)+'</b> <span>'+esc(v.categorie)+', '+esc(v.role.toLowerCase())+'</span>'});
            h+='<div class="fv-det">Véhicule'+(ve.length>1?'s':'')+' : '+(ve.length?ve.join(' · '):'<span>aucun affecté</span>')+'</div>';
            if(d.observations) h+='<div class="fv-obs">'+esc(d.observations)+'</div>';

            /* Performance de la période */
            var taux=d.taux_recette||0, tNiv=taux>=100?'ok':(taux>=80?'warn':'ko');
            var js=d.jours_saisis||0, ja=d.jours_atteints||0, rNiv=js?(ja/js>=0.8?'ok':(ja/js>=0.5?'warn':'ko')):'';
            h+='<div class="fv-perf-t">Performance <span>'+esc(d.periode)+'</span></div>';
            h+='<div class="fv-perf">';
            h+='<div><b>'+fmt(d.recette_totale)+' F</b><span>recette'+(d.recouvrement_mois?' dont '+fmt(d.recouvrement_mois)+' F recouvrés':'')+'</span></div>';
            h+='<div><b class="'+(d.objectif_mois?tNiv:'')+'">'+(d.objectif_mois?taux+' %':'—')+'</b><span>de l\'objectif'+(d.objectif_mois?' ('+fmt(d.objectif_mois)+' F)':'')+'</span>'
              +(d.objectif_mois?'<i class="fv-barre"><i class="'+tNiv+'" style="width:'+Math.min(100,taux)+'%"></i></i>':'')+'</div>';
            h+='<div><b class="'+rNiv+'">'+ja+' / '+js+'</b><span>jours à l\'objectif</span></div>';
            h+='<div><b class="'+(d.ecart_periode<0?'ko':'')+'">'+(d.ecart_periode>0?'+':'')+fmt(d.ecart_periode)+' F</b><span>écart cumulé</span></div>';
            h+='<div><b>'+fmt(d.pointage_mois)+' F</b><span>pointage</span></div>';
            h+='</div>';

            /* À surveiller */
            var sig=[];
            if(d.penalites_impayees) sig.push(['ko','penalites',d.penalites_impayees+' pénalité'+(d.penalites_impayees>1?'s':'')+' à solder ('+fmt(d.penalites_montant)+' F)']);
            if(d.recouvrements_actifs) sig.push(['warn','recouvrements',fmt(d.solde_recouvrement)+' F à recouvrer ('+d.recouvrements_actifs+' dossier'+(d.recouvrements_actifs>1?'s':'')+')']);
            if(!actif) sig.push(['warn','recettes','chauffeur inactif']);
            h+=ficheSignaux(sig,'fcTab');

            /* Détail */
            var onglets=[['recettes','Recettes',(d.recettes_historique||[]).length],['penalites','Pénalités',(d.penalites||[]).length],
                ['recouvrements','Recouvrements',(d.recouvrements||[]).length],['pannes','Pannes des véhicules',(d.pannes||[]).length]];
            if((d.vehicules_passes||[]).length) onglets.push(['vehicules','Anciens véhicules',d.vehicules_passes.length]);
            h+=ficheOnglets('fc','fcTab',onglets);

            h+=table('recettes',true,['Date','Véhicule','>Recette','>Objectif','>Écart','>Pointage','Motif'],
                (d.recettes_historique||[]).map(function(r){return '<tr>'+td(r.date)+td(esc(r.vehicule))+td(fmt(r.recette),1)+td(fmt(r.objectif),1)
                    +td((r.ecart>0?'+':'')+fmt(r.ecart),1,r.ecart<0?'ko':(r.ecart>0?'ok':'mut'))+td(r.pointage?fmt(r.pointage):'—',1,r.pointage?'':'mut')+td(esc(r.motif||''),0,'mut')+'</tr>'}),
                'Aucune recette enregistrée.', d.recettes_hors_periode&&(d.recettes_historique||[]).length?'Aucune recette sur la période : dernières saisies.':'');

            h+=table('penalites',false,['Date','Infraction','Véhicule','>Montant','Statut'],
                (d.penalites||[]).map(function(p){return '<tr>'+td(p.date)+td(esc(p.type))+td(esc(p.vehicule))+td(fmt(p.montant),1)+td(etat(FICHE_PENALITE[p.statut]||'mut',p.statut_label))+'</tr>'}),'Aucune pénalité.');

            h+=table('recouvrements',false,['Date','>Déficit','>Recouvré','>Reste','Statut'],
                (d.recouvrements||[]).map(function(rc){var l=FICHE_RECOUV[rc.statut]||['mut',rc.statut];
                    return '<tr>'+td(rc.date)+td(fmt(rc.deficit),1)+td(fmt(rc.recouvre),1)+td(rc.solde&&rc.statut==='actif'?fmt(rc.solde):'—',1,rc.solde&&rc.statut==='actif'?'ko':'mut')+td(etat(l[0],l[1]))+'</tr>'}),'Aucun recouvrement.');

            h+=table('pannes',false,['Date','Véhicule','Description','>Coût','Statut'],
                (d.pannes||[]).map(function(p){return '<tr>'+td(p.date)+td(esc(p.vehicule))+td(esc(p.description))+td(p.cout?fmt(p.cout):'—',1,p.cout?'':'mut')+td(etat(FICHE_PANNE[p.statut]||'mut',p.statut_label))+'</tr>'}),'Aucune panne sur ses véhicules.');

            if((d.vehicules_passes||[]).length) h+=table('vehicules',false,['Véhicule','Catégorie','Rôle'],
                d.vehicules_passes.map(function(v){return '<tr>'+td(esc(v.immatriculation))+td(esc(v.categorie),0,'mut')+td(esc(v.role),0,'mut')+'</tr>'}),'');

            contenu.innerHTML=h;
        })
        .catch(function(){contenu.innerHTML='<p style="color:var(--ko)">Erreur de chargement.</p>'});
}
function fcTab(nom){ ficheBasculer('fiche-ch-contenu','fc',nom); }
function fvTab(nom){ ficheBasculer('fiche-contenu','fv',nom); }

/* Filtres de liste : éléments [data-ligne] du conteneur cible ; les data-* peuvent contenir plusieurs valeurs séparées par « | » */
/* Maintenance : l'indicateur cliqué filtre la liste sur son alerte (un second clic l'enlève) */
function maintFiltre(alerte){
    var sel=document.querySelector('.filtre-bar[data-cible="tbl-maint"] [data-f="statut"]'); if(!sel) return;
    sel.value = sel.value === alerte ? '' : alerte;
    filtrerListe('tbl-maint');
    document.querySelectorAll('.m-ind-b').forEach(function(b){ b.classList.toggle('actif', b.getAttribute('onclick') === "maintFiltre('"+sel.value+"')"); });
}
function filtrerListe(cible){
    var bar=document.querySelector('.filtre-bar[data-cible="'+cible+'"]'), cont=document.getElementById(cible);
    if(!bar||!cont) return;
    var crit={};
    bar.querySelectorAll('[data-f]').forEach(function(el){ crit[el.dataset.f]=el.value.trim(); });
    var d1='',d2='', ex=bar.querySelector('[data-f="exercice"]');
    if(ex&&ex.value){ var o=ex.options[ex.selectedIndex]; d1=o.dataset.debut; d2=o.dataset.fin; }
    var q=(crit.q||'').toLowerCase(), n=0, tot=0, somme=0, aMontant=false;
    cont.querySelectorAll('[data-ligne]').forEach(function(el){
        tot++;
        var ok=true;
        if(d1){ var d=el.dataset.date||''; if(!d||d<d1||d>d2) ok=false; }
        ['vehicule','chauffeur','statut','type','categorie'].forEach(function(k){
            if(crit[k] && ('|'+(el.dataset[k]||'')+'|').indexOf('|'+crit[k]+'|')===-1) ok=false;
        });
        if(q && el.textContent.toLowerCase().indexOf(q)===-1) ok=false;
        el.style.display=ok?'':'none';
        if(ok){ n++; if(el.dataset.montant!==undefined){ aMontant=true; somme+=parseFloat(el.dataset.montant)||0; } }
        if(el.tagName==='TR'){
            // Lignes rattachées (détails, paiements) : suivent la ligne principale
            var s=el.nextElementSibling;
            while(s && !s.hasAttribute('data-ligne')){
                if(!ok){ s.dataset.fMasque='1'; s.style.display='none'; }
                else if(s.dataset.fMasque){ delete s.dataset.fMasque; s.style.display=s.classList.contains('detail-row')?'none':''; }
                s=s.nextElementSibling;
            }
        }
    });
    var res=bar.querySelector('[data-resultat]');
    if(res) res.innerHTML=tot ? '<strong>'+n+'</strong> / '+tot+' affiché(s)'+(aMontant?' · Total : <strong>'+Math.round(somme).toLocaleString('fr-FR')+' F</strong>':'') : '';
}
function effacerFiltres(cible){
    var bar=document.querySelector('.filtre-bar[data-cible="'+cible+'"]');
    if(!bar) return;
    bar.querySelectorAll('[data-f]').forEach(function(el){ el.value=''; });
    filtrerListe(cible);
}
document.addEventListener('DOMContentLoaded',function(){
    document.querySelectorAll('.filtre-bar[data-cible]').forEach(function(b){ filtrerListe(b.dataset.cible); });
});

function filtrerChauffeurs(){
    var statut=document.getElementById('fc-statut').value;
    var vehic=document.getElementById('fc-vehicule').value;
    var search=document.getElementById('fc-search').value.toLowerCase().trim();
    var rows=document.querySelectorAll('#tbl-chauffeurs tbody tr[data-nom]');
    rows.forEach(function(tr){
        var show=true;
        if(statut && tr.dataset.statut!==statut) show=false;
        if(vehic==='affecte' && tr.dataset.affecte!=='1') show=false;
        if(vehic==='non_affecte' && tr.dataset.affecte!=='0') show=false;
        if(search && tr.dataset.nom.indexOf(search)===-1) show=false;
        tr.style.display=show?'':'none';
    });
}

document.querySelectorAll('dialog').forEach(function(dlg){
    dlg.addEventListener('close',function(){
        var form=dlg.querySelector('form');
        if(form){form.reset();var m=dlg.querySelector('[id$="-method"]');if(m)m.innerHTML='';}
        if(window.Lieu && dlg.querySelector('.lieu')) Lieu.remplir(dlg.id, null);
        var titles={'dlg-vehicule':'{!! $icCar !!} Nouveau véhicule','dlg-panne':'{!! $icWrench !!} Déclarer une panne','dlg-recette':'{!! $icWallet !!} Nouvelle recette','dlg-maint':'{!! $icCalCheck !!} Nouvelle échéance','dlg-penal':'{!! $icAlert !!} Déclarer une pénalité','dlg-chauffeur':'{!! $icUser !!} Nouveau chauffeur','dlg-depense':'{!! $icDepense !!} Nouvelle dépense'};
        var t=titles[dlg.id];if(t){var h=dlg.querySelector('h3[id]');if(h)h.innerHTML=t;}
        if(dlg.id==='dlg-chauffeur')chStatutMode(null);
        if(dlg.id==='dlg-vehicule'){vStatutMode(null);if(form)form.action='{{ route("parc.vehicules.store") }}';document.getElementById('v-chauffeurs-list').innerHTML='';chauffRowIdx=0;}
        if(dlg.id==='dlg-panne'&&form)form.action='{{ route("parc.pannes.store") }}';
        if(dlg.id==='dlg-recette'&&form){form.action='{{ route("parc.recettes.store") }}';onVehiculeChange();}
        if(dlg.id==='dlg-maint'&&form){form.action='{{ route("parc.maintenances.store") }}';var pe=document.getElementById('m-pe');if(pe)pe._manuallySet=false;}
        if(dlg.id==='dlg-penal'&&form){form.action='{{ route("parc.penalites.store") }}';var pv=document.getElementById('pe-vehic');if(pv&&pv.value)majChauffeurs(pv.value,'pe-chauff');}
        if(dlg.id==='dlg-chauffeur'&&form)form.action='{{ route("parc.chauffeurs.store") }}';
        if(dlg.id==='dlg-depense'&&form)form.action='{{ route("parc.depenses.store") }}';
    });
});

function leverRecouvrement(id, chauffeur, solde){
    var f=document.getElementById('form-lever');
    f.action='{{ url("parc/recouvrements") }}/'+id+'/lever';
    f.reset();
    document.getElementById('lv-info').textContent=(chauffeur||'Chauffeur')+' · reste dû '+Number(solde).toLocaleString('fr-FR')+' F';
    document.getElementById('dlg-lever').showModal();
}
function demanderMotifAnnulation(form){
    var motif=prompt('Motif de l\'annulation (obligatoire) :');
    if(!motif||motif.trim().length<5){alert('Le motif est obligatoire (5 caractères minimum).');return false;}
    form.querySelector('.motif-annul-input').value=motif.trim();
    return true;
}
// Toggle info entreprise dans dialog versement
(function(){
    var src=document.getElementById('vs-source');
    if(src) src.addEventListener('change',function(){
        document.getElementById('vs-entreprise-info').style.display=(this.value==='entreprise')?'':'none';
    });
})();

function editerDepense(id){
    var d=depensesData[id]; if(!d)return;
    document.getElementById('dlg-depense-titre').innerHTML='{!! $icDepense !!} Modifier la dépense';
    document.getElementById('form-depense').action='{{ url("parc/depenses") }}/'+id;
    document.getElementById('depense-method').innerHTML='<input type="hidden" name="_method" value="PUT">';
    document.getElementById('de-date').value=d.date_depense;
    document.getElementById('de-type').value=d.type_depense;
    document.getElementById('de-montant').value=d.montant;
    document.getElementById('de-comment').value=d.commentaire||'';
    document.getElementById('dlg-depense').showModal();
}

// === Planning ===
// === Prêts ===
function ouvrirRembPret(pretId, beneficiaire, solde, debut){
    var rpd=document.querySelector('#form-remb-pret input[name=date_remboursement]'); if(rpd) rpd.dataset.min=debut||''; /* pas de remboursement avant le prêt */
    document.getElementById('dlg-rp-titre').textContent = 'Remboursement - ' + beneficiaire;
    document.getElementById('form-remb-pret').action = '/parc/prets/' + pretId + '/remboursement';
    document.getElementById('rp-montant').max = solde;
    document.getElementById('rp-montant').placeholder = 'Max ' + solde.toLocaleString('fr-FR') + ' F';
    document.getElementById('dlg-remb-pret').showModal();
}

// === Ressources ===
@php
$_resData = [];
foreach($autresRessources ?? [] as $_res) {
    $_resData[$_res->id] = [
        'date_ressource' => $_res->date_ressource->format('Y-m-d'),
        'type_ressource' => $_res->type_ressource,
        'montant' => $_res->montant,
        'source' => $_res->source,
        'description' => $_res->description,
        'vehicule_id' => $_res->vehicule_id,
        'caisse_destination' => $_res->caisse_destination,
    ];
}
@endphp
var resData = @json($_resData);
function ouvrirEditRessource(id){
    var d = resData[id];
    if(!d) return;
    document.getElementById('form-ressource').action = '/parc/ressources/' + id;
    document.getElementById('ressource-method').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    document.getElementById('rs-date').value = d.date_ressource;
    document.getElementById('rs-type').value = d.type_ressource;
    document.getElementById('rs-montant').value = d.montant;
    document.getElementById('rs-source').value = d.source || '';
    document.getElementById('rs-vehicule').value = d.vehicule_id || '';
    document.getElementById('rs-caisse').value = d.caisse_destination || 'generale';
    document.getElementById('rs-desc').value = d.description || '';
    document.getElementById('dlg-ressource').showModal();
}

// ═══ Boutons défilement horizontal ═══
document.addEventListener('DOMContentLoaded', function() {
    const arrowSvgL = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>';
    const arrowSvgR = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 6 15 12 9 18"/></svg>';

    // Tab-bar scroll arrows
    var tabBar = document.getElementById('tab-bar');
    var tabL = document.getElementById('tab-arrow-l');
    var tabR = document.getElementById('tab-arrow-r');
    if (tabBar && tabL && tabR) {
        function updateTabArrows() {
            tabL.style.display = tabBar.scrollLeft > 5 ? 'flex' : 'none';
            tabR.style.display = tabBar.scrollLeft + tabBar.clientWidth < tabBar.scrollWidth - 5 ? 'flex' : 'none';
        }
        tabBar.addEventListener('scroll', updateTabArrows);
        window.addEventListener('resize', updateTabArrows);
        setTimeout(updateTabArrows, 200);
    }

    document.querySelectorAll('.panneau[style*="overflow-x"], div[style*="overflow-x:auto"]').forEach(function(el) {
        if (el.closest('dialog')) return;
        if (el.scrollWidth <= el.clientWidth + 10) return;

        var wrap = document.createElement('div');
        wrap.className = 'scroll-wrap';
        el.parentNode.insertBefore(wrap, el);
        wrap.appendChild(el);

        var btnL = document.createElement('button');
        btnL.type = 'button';
        btnL.className = 'scroll-arrow left';
        btnL.innerHTML = arrowSvgL;
        btnL.addEventListener('click', function() { el.scrollBy({left: -200, behavior: 'smooth'}); });

        var btnR = document.createElement('button');
        btnR.type = 'button';
        btnR.className = 'scroll-arrow right';
        btnR.innerHTML = arrowSvgR;
        btnR.addEventListener('click', function() { el.scrollBy({left: 200, behavior: 'smooth'}); });

        wrap.insertBefore(btnL, el);
        wrap.appendChild(btnR);

        function updateArrows() {
            btnL.style.display = el.scrollLeft > 5 ? 'flex' : 'none';
            btnR.style.display = el.scrollLeft + el.clientWidth < el.scrollWidth - 5 ? 'flex' : 'none';
        }
        el.addEventListener('scroll', updateArrows);
        window.addEventListener('resize', updateArrows);
        setTimeout(updateArrows, 200);
    });
});
</script>
@endpush

@push('scripts')
<script>
/* Documents du parc : dossier d'une opération, dépôt (glisser-déposer), renouvellement, aperçu, retrait motivé */
(function(){
const dlg = () => document.getElementById('dlg-docs');
const zone = () => document.getElementById('docs-contenu');
const jeton = '{{ csrf_token() }}';

/* Aperçu (véhicule ou chauffeur) chargé sur le même écran ; « zone » : conteneur [data-apx-zone] (par défaut celui de l'onglet actif) */
const APX_URL = @json(url('/parc/apercu'));
const APX_PERIODE = @json(http_build_query(array_filter(['exercice' => $exercice, 'du' => $exDebut?->toDateString(), 'au' => $exFin?->toDateString()])));
window.ouvrirApercu = function(type, id, zone){
    if (!zone) {
        const onglet = {vehicule: 'vehicules', chauffeur: 'chauffeurs', panne: 'pannes', maintenance: 'maint'}[type];
        const panneau = document.getElementById('tab-' + onglet);
        if (panneau && !panneau.classList.contains('actif')) changerOnglet(onglet);
        zone = document.getElementById('apx-' + onglet);
        if (panneau) panneau.classList.add('avec-apx');
    }
    if (!zone) return;
    zone.hidden = false;
    zone.dataset.type = type; zone.dataset.id = id;
    const corps = zone.querySelector('.apx-corps') || zone;
    if (!corps.querySelector('.apx[data-id="' + id + '"][data-type="' + type + '"]')) corps.innerHTML = '<div class="apx-charge">Chargement…</div>';
    document.querySelectorAll('[data-apercu]').forEach(r => r.classList.toggle('apx-actif', r.dataset.apercu === type + '-' + id));
    fetch(APX_URL + '/' + type + '/' + id + '?' + APX_PERIODE, {headers: {'X-Requested-With': 'XMLHttpRequest'}})
        .then(r => r.ok ? r.text() : Promise.reject(r.status))
        .then(h => { corps.innerHTML = h; })
        .catch(() => { corps.innerHTML = '<div class="apx-charge">L\'aperçu n\'a pas pu être chargé.</div>'; });
};
window.fermerApercu = function(btn){
    const zone = btn.closest('[data-apx-zone]'); if (!zone) return;
    zone.hidden = true; delete zone.dataset.id;
    const panneau = zone.closest('.tab-panel'); if (panneau) panneau.classList.remove('avec-apx');
    document.querySelectorAll('[data-apercu]').forEach(r => r.classList.remove('apx-actif'));
};
/* Un document ajouté, renouvelé ou retiré : les aperçus ouverts se mettent à jour */
window.rafraichirApercus = function(){
    document.querySelectorAll('[data-apx-zone]').forEach(z => { if (!z.hidden && z.dataset.id) ouvrirApercu(z.dataset.type, z.dataset.id, z); });
};
document.addEventListener('DOMContentLoaded', function(){
    const d = document.getElementById('dlg-docs');
    if (d) d.addEventListener('close', () => window.rafraichirApercus());
});

window.ouvrirDocuments = function(type, id){
    zone().innerHTML = '<div class="docs-chargement">Chargement du dossier…</div>';
    if (!dlg().open) dlg().showModal();
    fetch('{{ url('/parc/documents') }}/' + type + '/' + id, {headers: {'X-Requested-With': 'XMLHttpRequest'}})
        .then(r => r.ok ? r.text() : Promise.reject(r.status))
        .then(h => { zone().innerHTML = h; })
        .catch(() => { zone().innerHTML = '<div class="docs-chargement">Le dossier n\'a pas pu être chargé.</div>'; });
};

function majCompteur(type, id, c){
    document.querySelectorAll('[data-docs="' + type + '-' + id + '"]').forEach(b => {
        b.querySelector('.docs-n').textContent = c.n || '';
        b.classList.toggle('a-docs', c.n > 0);
        ['v-semaine', 'v-proche', 'v-retard'].forEach(k => b.classList.remove(k));
        if (c.niveau && c.niveau !== 'ok') b.classList.add('v-' + c.niveau);
        b.title = 'Documents' + (c.n ? ' (' + c.n + ')' : '');
    });
}

function appliquer(j){
    if (j.html) zone().innerHTML = j.html;
    const d = zone().querySelector('.docs');
    if (d && j.compteur) majCompteur(d.dataset.type, d.dataset.id, j.compteur);
    if (j.message) {
        // bandeau bien visible sous le titre du dossier (à défaut, message près du bouton Joindre)
        const tete = zone().querySelector('.docs-tete');
        const m = zone().querySelector('.docs-msg'); if (m && !tete) { m.textContent = j.message; m.className = 'docs-msg ' + (j.ok ? 'ok' : 'ko'); }
        if (tete) {
            const b = document.createElement('div'); b.className = 'docs-retour ' + (j.ok === false ? 'ko' : 'ok'); b.setAttribute('role', 'status'); b.textContent = j.message;
            tete.after(b); setTimeout(() => b.remove(), 7000);
        }
    }
}

function erreurs(j){
    if (j && j.errors) return Object.values(j.errors).flat().join(' ');
    return (j && j.message) || 'L\'opération a échoué.';
}

/* Fichiers choisis : cumulés d'un choix à l'autre, chacun avec sa légende (vignette pour une image) */
const listeFichiers = new WeakMap();
function majChoix(form){
    const input = form.querySelector('input[type=file]'), lab = input.closest('.docs-zone'), t = lab.querySelector('.docs-zone-txt');
    const fichiers = listeFichiers.get(form) || [];
    const dt = new DataTransfer(); fichiers.forEach(x => dt.items.add(x.f)); input.files = dt.files;
    const n = fichiers.length;
    lab.classList.toggle('choisi', n > 0);
    t.textContent = '';
    const b = document.createElement('strong');
    if (n) { b.textContent = n + ' fichier' + (n > 1 ? 's' : ''); t.append(b, ' prêt' + (n > 1 ? 's' : '') + ' à joindre — cliquez pour en ajouter'); }
    else { b.textContent = 'Choisir des fichiers'; t.append(b, ' ou les glisser ici'); }
    const zone = form.querySelector('.docs-choisis');
    zone.hidden = !n; zone.innerHTML = '';
    fichiers.forEach((x, i) => {
        const el = document.createElement('div'); el.className = 'docs-fichier';
        const vig = document.createElement('span'); vig.className = 'vig';
        if (x.f.type.startsWith('image/')) { x.url = x.url || URL.createObjectURL(x.f); vig.style.backgroundImage = 'url(' + x.url + ')'; }
        else vig.textContent = (x.f.name.split('.').pop() || '').toUpperCase().slice(0, 4);
        const corps = document.createElement('div'); corps.className = 'corps';
        const nom = document.createElement('div'); nom.className = 'nom'; nom.textContent = x.f.name; nom.title = x.f.name;
        const leg = document.createElement('input'); leg.type = 'text'; leg.maxLength = 200; leg.placeholder = 'Légende (facultatif)'; leg.value = x.legende || '';
        leg.setAttribute('aria-label', 'Légende de ' + x.f.name);
        leg.addEventListener('input', () => { x.legende = leg.value; });
        corps.append(nom, leg);
        const rm = document.createElement('button'); rm.type = 'button'; rm.className = 'retirer'; rm.innerHTML = '&#10005;'; rm.title = 'Retirer ce fichier';
        rm.addEventListener('click', () => { if (x.url) URL.revokeObjectURL(x.url); fichiers.splice(i, 1); majChoix(form); });
        el.append(vig, corps, rm); zone.appendChild(el);
    });
}
function ajouterFichiers(form, liste){
    const fichiers = listeFichiers.get(form) || [];
    const unique = form.querySelector('input[type=file]').multiple === false;
    if (unique) fichiers.length = 0;
    [...liste].forEach(f => { if (!fichiers.some(x => x.f.name === f.name && x.f.size === f.size)) fichiers.push({f, legende: ''}); });
    if (unique) fichiers.splice(1);
    listeFichiers.set(form, fichiers);
    majChoix(form);
}
window.fichiersChoisis = function(input){
    const form = input.closest('form');
    const nouveaux = [...input.files];
    ajouterFichiers(form, nouveaux);
};
window.deposerGlisser = function(e, lab){
    e.preventDefault(); lab.classList.remove('survol');
    ajouterFichiers(lab.closest('form'), e.dataTransfer.files);
};
window.categorieDocChange = function(sel){
    const exp = sel.form.querySelector('.docs-exp');
    exp.hidden = sel.selectedOptions[0].dataset.expire !== '1';
    if (exp.hidden) exp.querySelector('input').value = '';
};

window.deposerDocuments = function(e, form){
    e.preventDefault();
    const btn = form.querySelector('.docs-btn'), msg = form.querySelector('.docs-msg');
    btn.disabled = true; msg.className = 'docs-msg'; msg.textContent = 'Envoi en cours…';
    const fd = new FormData(form);
    const sel = form.querySelector('select[name=categorie]');
    if (sel.disabled) fd.set('categorie', sel.value);
    // Une légende par fichier, dans l'ordre des fichiers
    fd.delete('legendes[]');
    (listeFichiers.get(form) || []).forEach(x => fd.append('legendes[]', x.legende || ''));
    fetch(form.dataset.action, {method: 'POST', body: fd, headers: {'X-CSRF-TOKEN': jeton, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
        .then(r => r.json().then(j => ({ok: r.ok, j})))
        .then(({ok, j}) => { if (ok) appliquer(j); else { btn.disabled = false; msg.className = 'docs-msg ko'; msg.textContent = erreurs(j); } })
        .catch(() => { btn.disabled = false; msg.className = 'docs-msg ko'; msg.textContent = 'Envoi impossible (fichier trop volumineux ?).'; });
    return false;
};

window.renouvelerDocument = function(btn, id, libelle, categorie){
    const form = zone().querySelector('.docs-depot');
    if (!form) return;
    form.querySelector('input[name=remplace_id]').value = id;
    const sel = form.querySelector('select[name=categorie]');
    sel.value = categorie; sel.disabled = true; categorieDocChange(sel);
    form.querySelector('input[type=file]').multiple = false;
    form.querySelector('.docs-renouv').hidden = false;
    form.querySelector('.docs-renouv-nom').textContent = libelle;
    form.querySelector('.docs-btn span').textContent = 'Renouveler';
    form.scrollIntoView({behavior: 'smooth', block: 'start'});
};
window.annulerRenouvellement = function(form){
    form.querySelector('input[name=remplace_id]').value = '';
    form.querySelector('select[name=categorie]').disabled = false;
    form.querySelector('input[type=file]').multiple = true;
    form.querySelector('.docs-renouv').hidden = true;
    form.querySelector('.docs-btn span').textContent = 'Joindre';
};

window.retirerDocument = function(btn, url){
    const motif = prompt('Motif du retrait de ce document (obligatoire, 5 caractères min.) :');
    if (motif === null) return;
    if (motif.trim().length < 5) { alert('Le motif est obligatoire (5 caractères minimum).'); return; }
    const d = zone().querySelector('.docs');
    const fd = new FormData();
    fd.append('_method', 'DELETE'); fd.append('motif_suppression', motif.trim());
    if (d) { fd.append('dossier_type', d.dataset.type); fd.append('dossier_id', d.dataset.id); }
    btn.disabled = true;
    fetch(url, {method: 'POST', body: fd, headers: {'X-CSRF-TOKEN': jeton, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
        .then(r => r.json().then(j => ({ok: r.ok, j})))
        .then(({ok, j}) => { if (ok) appliquer(j); else { btn.disabled = false; alert(erreurs(j)); } })
        .catch(() => { btn.disabled = false; alert('Le retrait a échoué.'); });
};

/* Sélection de plusieurs documents : cases à cocher, puis retrait groupé avec un motif commun */
function majSelectionDocs(){
    const d = zone().querySelector('.docs'); if (!d) return;
    const n = d.querySelectorAll('.doc[data-retirable].coche').length;
    d.querySelector('.docs-sel-n').textContent = n + ' sélectionné' + (n > 1 ? 's' : '');
    const ok = d.querySelector('.docs-sel-ok'), c = ok.querySelector('.n');
    ok.disabled = !n; c.hidden = !n; c.textContent = n;
    ok.title = n ? 'Retirer ' + (n > 1 ? 'les ' + n + ' documents sélectionnés' : 'le document sélectionné') : 'Cochez des documents à retirer';
}
window.selectionDocuments = function(actif){
    const d = zone().querySelector('.docs'); if (!d) return;
    d.classList.toggle('sel-mode', actif);
    d.querySelector('.docs-sel-btn').hidden = actif;
    d.querySelector('.docs-selbar').hidden = !actif;
    d.querySelectorAll('.doc[data-retirable]').forEach(doc => {
        let cb = doc.querySelector('.doc-coche');
        if (actif && !cb) {
            cb = document.createElement('input'); cb.type = 'checkbox'; cb.className = 'doc-coche';
            cb.setAttribute('aria-label', 'Sélectionner ' + (doc.dataset.libelle || 'ce document'));
            cb.addEventListener('change', () => { doc.classList.toggle('coche', cb.checked); majSelectionDocs(); });
            doc.prepend(cb);
        }
        if (!actif) { cb?.remove(); doc.classList.remove('coche'); }
    });
    majSelectionDocs();
};
window.selectionDocumentsTout = function(){
    const d = zone().querySelector('.docs'); if (!d) return;
    const cases = [...d.querySelectorAll('.doc[data-retirable] .doc-coche')];
    const tout = cases.some(cb => !cb.checked);
    cases.forEach(cb => { cb.checked = tout; cb.closest('.doc').classList.toggle('coche', tout); });
    majSelectionDocs();
};
// En mode sélection, un clic sur la ligne coche le document (sans ouvrir l'aperçu ni lancer d'action)
document.addEventListener('click', e => {
    const doc = e.target.closest('.docs.sel-mode .doc[data-retirable]');
    if (!doc || e.target.classList.contains('doc-coche')) return;
    e.preventDefault(); e.stopPropagation();
    const cb = doc.querySelector('.doc-coche'); cb.checked = !cb.checked;
    doc.classList.toggle('coche', cb.checked); majSelectionDocs();
}, true);
window.retirerSelectionDocuments = function(url){
    const d = zone().querySelector('.docs'); if (!d) return;
    const choisis = [...d.querySelectorAll('.doc[data-retirable].coche')];
    if (!choisis.length) return;
    const noms = choisis.slice(0, 8).map(x => '• ' + (x.dataset.libelle || '')).join('\n') + (choisis.length > 8 ? '\n… et ' + (choisis.length - 8) + ' autre(s)' : '');
    const motif = prompt('Retirer ' + choisis.length + ' document' + (choisis.length > 1 ? 's' : '') + ' du dossier :\n' + noms + '\n\nMotif du retrait (obligatoire, 5 caractères min.) :');
    if (motif === null) return;
    if (motif.trim().length < 5) { alert('Le motif est obligatoire (5 caractères minimum).'); return; }
    const fd = new FormData();
    choisis.forEach(x => fd.append('ids[]', x.dataset.docId));
    fd.append('motif_suppression', motif.trim());
    fd.append('dossier_type', d.dataset.type); fd.append('dossier_id', d.dataset.id);
    const btn = d.querySelector('.docs-sel-ok'); btn.disabled = true;
    fetch(url, {method: 'POST', body: fd, headers: {'X-CSRF-TOKEN': jeton, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
        .then(r => r.json().then(j => ({ok: r.ok, j})))
        .then(({ok, j}) => { if (ok) appliquer(j); else { btn.disabled = false; alert(erreurs(j)); } })
        .catch(() => { btn.disabled = false; alert('Le retrait a échoué.'); });
};

window.rejoindreDocument = function(input, url){
    if (!input.files.length) return;
    const lab = input.closest('.doc-rejoindre'), d = zone().querySelector('.docs');
    const fd = new FormData();
    fd.append('fichier', input.files[0]);
    if (d) { fd.append('dossier_type', d.dataset.type); fd.append('dossier_id', d.dataset.id); }
    lab.classList.add('envoi'); lab.querySelector('span').textContent = 'Envoi…';
    fetch(url, {method: 'POST', body: fd, headers: {'X-CSRF-TOKEN': jeton, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
        .then(r => r.json().then(j => ({ok: r.ok, j})))
        .then(({ok, j}) => { if (ok) appliquer(j); else { lab.classList.remove('envoi'); lab.querySelector('span').textContent = 'Joindre le fichier'; alert(erreurs(j)); } })
        .catch(() => { lab.classList.remove('envoi'); lab.querySelector('span').textContent = 'Joindre le fichier'; alert('Envoi impossible (fichier trop volumineux ?).'); });
};

window.apercuDocument = function(url, genre, titre, dl){
    const a = document.getElementById('dlg-apercu'), c = document.getElementById('apercu-corps');
    document.getElementById('apercu-titre').textContent = titre;
    document.getElementById('apercu-dl').href = dl;
    c.innerHTML = '';
    const el = document.createElement(genre === 'pdf' ? 'iframe' : 'img');
    if (genre === 'pdf') el.title = titre; else { el.alt = titre; el.decoding = 'async'; }
    // indicateur pendant le chargement (gros PDF, photo)
    c.classList.add('charge'); el.addEventListener('load', () => c.classList.remove('charge'), {once: true});
    // photo absente du serveur : message à la place de l'image brisée
    if (genre !== 'pdf') el.addEventListener('error', () => {
        c.classList.remove('charge');
        c.innerHTML = '<div class="apercu-absent"><strong>Fichier introuvable sur le serveur</strong><span>Le document est enregistré mais son fichier n’est plus présent. Renouvelez-le pour joindre à nouveau le fichier.</span></div>';
    }, {once: true});
    el.src = url;
    c.appendChild(el);
    a.showModal();
};
document.getElementById('dlg-apercu')?.addEventListener('close', () => { document.getElementById('apercu-corps').innerHTML = ''; });
})();
</script>
@endpush
