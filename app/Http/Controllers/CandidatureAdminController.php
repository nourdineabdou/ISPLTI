<?php

namespace App\Http\Controllers;

use App\Mail\CandidatureAccepteeMail;
use App\Mail\CandidatureRefuseeMail;
use App\Models\CandidatureMaster;
use App\Models\DocumentCandidature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class CandidatureAdminController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            $query = CandidatureMaster::with('master')->select([
                'id', 'master_id', 'numero_candidature', 'nom', 'prenom', 'email', 'statut', 'paiement_statut', 'created_at',
            ]);

            if (request()->filled('statut')) {
                $query->where('statut', request('statut'));
            }
            if (request()->filled('paiement')) {
                request('paiement') === 'aucun'
                    ? $query->where('statut', 'accepte')->whereNull('paiement_statut')
                    : $query->where('paiement_statut', request('paiement'));
            }

            return datatables()->of($query)
                ->addColumn('master', fn($c) => $c->master->code ?? '-')
                ->addColumn('action', function ($c) {
                    $actions = [
                        [
                            'label' => 'Voir le dossier',
                            'onclick' => "window.location.href='" . route('candidatures.show', $c->id) . "'",
                            'permission' => true,
                        ],
                    ];
                    return view('components.buttons.action', compact('actions'));
                })
                ->editColumn('statut', function ($c) {
                    $badges = [
                        'brouillon' => 'secondary',
                        'soumis' => 'info',
                        'en_cours' => 'warning',
                        'accepte' => 'success',
                        'refuse' => 'danger',
                    ];
                    $couleur = $badges[$c->statut] ?? 'secondary';
                    return '<span class="badge badge-' . $couleur . '">' . ucfirst($c->statut) . '</span>';
                })
                ->addColumn('paiement', function ($c) {
                    if ($c->statut !== 'accepte') {
                        return '<span class="text-muted">-</span>';
                    }
                    [$couleur, $libelle] = [
                        'en_attente' => ['warning', 'À vérifier'],
                        'valide' => ['success', 'Payé'],
                        'rejete' => ['danger', 'Rejeté'],
                    ][$c->paiement_statut] ?? ['secondary', 'Non payé'];
                    return '<span class="badge badge-' . $couleur . '">' . $libelle . '</span>';
                })
                ->rawColumns(['action', 'statut', 'paiement'])
                ->make(true);
        }

        return view('pages.candidatures.index', [
            'title' => 'Candidatures',
        ]);
    }

    public function show($id)
    {
        $candidature = CandidatureMaster::with([
            'master',
            'diplomes',
            'langues.langue',
            'experiencesProfessionnelles',
            'formations',
            'projetsRecherche',
            'lettreMotivation',
            'documents',
        ])->findOrFail($id);

        $photo = $candidature->documents->firstWhere('type_document', 'photo');
        $capturePaiement = $candidature->documents->firstWhere('type_document', 'capture_paiement');

        return view('pages.candidatures.show', compact('candidature', 'photo', 'capturePaiement'));
    }

    /** Valider ou rejeter la capture de paiement envoyée par un candidat accepté. */
    public function paiementDecision(Request $request, $id)
    {
        $request->validate([
            'decision' => 'required|in:valide,rejete',
            'paiement_commentaire' => 'nullable|string|max:1000|required_if:decision,rejete',
        ], [
            'paiement_commentaire.required_if' => 'Indiquez au candidat pourquoi le paiement est rejeté.',
        ]);

        $candidature = CandidatureMaster::findOrFail($id);
        if (!$candidature->capturePaiement()->exists()) {
            return back()->with('error', "Ce candidat n'a envoyé aucune capture de paiement.");
        }

        $valide = $request->input('decision') === 'valide';
        $candidature->paiement_statut = $request->input('decision');
        $candidature->paiement_commentaire = $valide ? null : $request->input('paiement_commentaire');
        $candidature->paiement_valide_at = $valide ? now() : null;
        $candidature->save();

        return back()->with('success', $valide ? 'Paiement validé.' : 'Paiement rejeté : le candidat peut envoyer une nouvelle capture.');
    }

    public function document($id, $documentId)
    {
        $document = DocumentCandidature::where('candidature_id', $id)->findOrFail($documentId);
        if (!Storage::disk('local')->exists($document->chemin_fichier)) {
            abort(404, 'Fichier introuvable');
        }
        return response(Storage::disk('local')->get($document->chemin_fichier), 200)
            ->header('Content-Type', Storage::disk('local')->mimeType($document->chemin_fichier))
            ->header('Content-Disposition', 'inline; filename="' . $document->nom_fichier . '"');
    }

    public function fichier($id, Request $request)
    {
        $path = $request->query('path');
        if (!$path || !str_starts_with($path, "candidatures/{$id}/")) {
            abort(403);
        }
        if (!Storage::disk('local')->exists($path)) {
            abort(404, 'Fichier introuvable');
        }
        return response(Storage::disk('local')->get($path), 200)
            ->header('Content-Type', Storage::disk('local')->mimeType($path));
    }

    public function telechargerZip($id)
    {
        $candidature = CandidatureMaster::findOrFail($id);
        $folderPath = storage_path("app/candidatures/{$id}");
        if (!file_exists($folderPath)) {
            return back()->with('error', 'Aucun document trouvé pour cette candidature.');
        }

        $nomBase = Str::slug($candidature->nom . '-' . $candidature->prenom) . '-' . $candidature->numero_candidature;
        $zipFileName = "{$nomBase}.zip";
        $zipFilePath = storage_path("app/candidatures/{$zipFileName}");

        $zip = new ZipArchive();
        if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folderPath));
            foreach ($files as $file) {
                if (!$file->isDir()) {
                    $filePath = $file->getRealPath();
                    $relativePath = substr($filePath, strlen($folderPath) + 1);
                    $zip->addFile($filePath, $relativePath);
                }
            }
            $zip->close();
        } else {
            return back()->with('error', 'Impossible de créer le fichier ZIP.');
        }

        return response()->download($zipFilePath, $zipFileName)->deleteFileAfterSend(true);
    }

    public function changerStatut($id, $statut)
    {
        $statutsValides = ['brouillon', 'soumis', 'en_cours'];
        if (!in_array($statut, $statutsValides)) {
            abort(400, 'Statut invalide');
        }
        $candidature = CandidatureMaster::findOrFail($id);
        $candidature->update(['statut' => $statut]);

        return back()->with('success', 'Statut mis à jour avec succès.');
    }

    public function decision(Request $request, $id)
    {
        // sur mobile la connexion est souvent moins stable : on evite que l'envoi
        // de l'email soit interrompu si l'admin quitte la page juste apres avoir valide
        if ($this->estMobile($request)) {
            ignore_user_abort(true);
        }

        $request->validate([
            'decision' => 'required|in:accepte,refuse',
            'commentaire_admin' => 'nullable|string|max:2000',
        ]);

        $candidature = CandidatureMaster::with('master')->findOrFail($id);
        $candidature->statut = $request->input('decision');
        $candidature->commentaire_admin = $request->input('commentaire_admin');
        $candidature->save();

        try {
            if ($request->input('decision') === 'accepte') {
                Mail::to($candidature->email)->send(new CandidatureAccepteeMail($candidature));
            } else {
                Mail::to($candidature->email)->send(new CandidatureRefuseeMail($candidature));
            }
        } catch (\Throwable $e) {
            Log::error('Echec envoi email decision candidature', [
                'candidature_id' => $candidature->id,
                'email' => $candidature->email,
                'erreur' => $e->getMessage(),
            ]);
            return back()->with('error', 'Décision enregistrée mais l\'email n\'a pas pu être envoyé au candidat.');
        }

        return back()->with('success', 'Décision enregistrée et email envoyé au candidat.');
    }

    public function renvoyerEmail(Request $request, $id)
    {
        $candidature = CandidatureMaster::with('master')->findOrFail($id);

        if (!in_array($candidature->statut, ['accepte', 'refuse'])) {
            return back()->with('error', "Aucune décision n'a encore été envoyée pour cette candidature.");
        }

        if ($this->estMobile($request)) {
            ignore_user_abort(true);
        }

        try {
            if ($candidature->statut === 'accepte') {
                Mail::to($candidature->email)->send(new CandidatureAccepteeMail($candidature));
            } else {
                Mail::to($candidature->email)->send(new CandidatureRefuseeMail($candidature));
            }
        } catch (\Throwable $e) {
            Log::error('Echec renvoi email decision candidature', [
                'candidature_id' => $candidature->id,
                'email' => $candidature->email,
                'erreur' => $e->getMessage(),
            ]);
            return back()->with('error', "L'email n'a pas pu être renvoyé au candidat.");
        }

        return back()->with('success', 'Email renvoyé au candidat.');
    }

    private function estMobile(Request $request): bool
    {
        return (bool) preg_match(
            '/Mobi|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Windows Phone/i',
            $request->userAgent() ?? ''
        );
    }

}
