@extends('layouts_site.main')
@section('content')
    @php
        $statutPaiement = $candidature->paiement_statut; // null | en_attente | valide | rejete
        $etape = match ($statutPaiement) {
            'valide' => 4,
            'en_attente' => 3,
            default => 1,
        };
        $captureEstImage = $capture && in_array(strtolower($capture->extension), ['jpg', 'jpeg', 'png', 'webp']);
    @endphp

    <style>
        .pay-page { color: #1f2d3d; font-size: 1rem; line-height: 1.6; }
        .pay-page .pay-card { background: #fff; border-radius: 1rem; box-shadow: 0 2px 14px rgba(16, 40, 32, .08); padding: 1.5rem; }
        .pay-page h2, .pay-page h3 { color: #12352a; }
        .pay-muted { color: #4f5d6b; }

        /* bandeau félicitations */
        .pay-hero { background: linear-gradient(135deg, #067a4f 0%, #0b5f66 100%); color: #fff; border-radius: 1rem; padding: 1.5rem; }
        .pay-hero h2 { color: #fff; font-size: clamp(1.25rem, 4.5vw, 1.75rem); font-weight: 700; margin-bottom: .5rem; }
        .pay-hero p { color: #fff; margin: 0; font-size: 1.02rem; }
        .pay-montant { display: inline-flex; align-items: baseline; gap: .5rem; flex-wrap: wrap; background: #fff; color: #067a4f;
                       border-radius: .75rem; padding: .5rem 1rem; margin-top: 1rem; font-weight: 700; }
        .pay-montant span { color: #4f5d6b; font-weight: 600; font-size: .95rem; }
        .pay-montant strong { font-size: 1.5rem; }

        /* étapes */
        .pay-steps { display: flex; padding: 0; margin: 0; list-style: none; }
        .pay-step { flex: 1 1 0; min-width: 0; text-align: center; position: relative; color: #6b7785; font-size: .9rem; font-weight: 600; }
        .pay-step .dot { width: 36px; height: 36px; border-radius: 50%; margin: 0 auto .35rem; display: flex; align-items: center; justify-content: center;
                         background: #e3e8ec; color: #4f5d6b; font-weight: 700; position: relative; z-index: 1; }
        .pay-step:not(:last-child)::after { content: ''; position: absolute; top: 17px; inset-inline-start: 50%; width: 100%; height: 3px; background: #e3e8ec; }
        .pay-step.done .dot, .pay-step.active .dot { background: #067a4f; color: #fff; }
        .pay-step.done:not(:last-child)::after { background: #067a4f; }
        .pay-step.active { color: #067a4f; }

        /* QR + code */
        .pay-qr { background: linear-gradient(160deg, #0b5f66, #128f95); color: #fff; border-radius: 1rem; padding: 1.5rem; text-align: center; }
        .pay-qr img { width: 100%; max-width: 260px; border-radius: .9rem; box-shadow: 0 8px 24px rgba(0, 0, 0, .25); }
        .pay-qr .label { font-size: .85rem; text-transform: uppercase; letter-spacing: .05em; font-weight: 600; color: #e6fbfb; }
        .pay-code { font-family: ui-monospace, Menlo, Consolas, monospace; font-weight: 700; color: #fff; line-height: 1.2;
                    font-size: clamp(1.9rem, 9vw, 2.4rem); letter-spacing: .2em; direction: ltr; }
        .pay-btn-copy { background: #fff; color: #0b5f66; border: 0; border-radius: 2rem; padding: .5rem 1.25rem; font-weight: 700; font-size: .95rem; }
        .pay-btn-copy:hover { background: #e6fbfb; }

        /* instructions */
        .pay-list { list-style: none; padding: 0; margin: 0; counter-reset: e; }
        .pay-list li { counter-increment: e; display: flex; gap: .85rem; align-items: flex-start; padding: .55rem 0; border-bottom: 1px solid #eef1f3; }
        .pay-list li:last-child { border-bottom: 0; }
        .pay-list li::before { content: counter(e); flex: 0 0 30px; height: 30px; border-radius: 50%; background: #067a4f; color: #fff;
                               font-weight: 700; font-size: .9rem; display: flex; align-items: center; justify-content: center; margin-top: .1rem; }
        .pay-list li > div { min-width: 0; overflow-wrap: anywhere; }
        .pay-ref { display: inline-flex; align-items: center; gap: .4rem; background: #eef7f3; color: #067a4f; border-radius: .5rem;
                   padding: .15rem .6rem; font-weight: 700; direction: ltr; }
        .pay-ref button { border: 0; background: none; padding: 0; color: #067a4f; font-size: 1rem; line-height: 1; }

        /* envoi */
        .pay-drop { display: block; border: 2px dashed #8cc7b1; border-radius: 1rem; padding: 1.5rem 1rem; text-align: center; cursor: pointer;
                    background: #f4faf7; transition: .2s; color: #1f2d3d; }
        .pay-drop:hover, .pay-drop.drag { border-color: #067a4f; background: #e7f5ee; }
        .pay-drop .big { font-size: 2.25rem; line-height: 1; }
        .pay-preview { max-width: 100%; max-height: 260px; border-radius: .75rem; object-fit: contain; }
        .pay-submit { background: #067a4f; color: #fff; border: 0; border-radius: 2rem; padding: .85rem 1rem; font-weight: 700; font-size: 1.05rem; width: 100%; }
        .pay-submit:hover { background: #056641; color: #fff; }
        .pay-submit:disabled { opacity: .7; }

        .pay-alert { border-radius: 1rem; padding: 1rem 1.25rem; font-size: 1rem; }

        @media (max-width: 575.98px) {
            .pay-page .pay-card, .pay-hero, .pay-qr { padding: 1.15rem; }
            .pay-step { font-size: .78rem; }
            .pay-step .dot { width: 32px; height: 32px; }
            .pay-step:not(:last-child)::after { top: 15px; }
        }
    </style>

    <div class="page-title dark-background" style="background-image: url( {{ asset('isptli_apparences.png') }});">
        <div class="container position-relative">
            <h1>💳 @lang('candidature.paiement_titre')</h1>
            <p>{{ $candidature->prenom }} {{ $candidature->nom }} — {{ $candidature->numero_candidature }}</p>
        </div>
    </div>

    <section class="posts pay-page" style="padding-top: 1.75rem;">
        <div class="container" style="max-width: 1100px;">
            @if(session('error'))
                <div class="alert alert-warning pay-alert">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success pay-alert">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger pay-alert">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- félicitations + montant --}}
            <div class="pay-hero mb-3">
                <h2>🎉 @lang('candidature.paiement_felicitations', ['prenom' => $candidature->prenom])</h2>
                <p>@lang('candidature.paiement_intro', ['master' => $candidature->master->intituleLocalise()])</p>
                @if($paiement['montant'] && $statutPaiement !== 'valide')
                    <div class="pay-montant">
                        <span>@lang('candidature.paiement_montant') :</span>
                        <strong dir="ltr">{{ $paiement['montant'] }}</strong>
                    </div>
                @endif
            </div>

            {{-- étapes --}}
            <div class="pay-card mb-3">
                <ol class="pay-steps">
                    @foreach([1 => 'paiement_etape_payer', 2 => 'paiement_etape_capture', 3 => 'paiement_etape_verification'] as $n => $cle)
                        <li class="pay-step {{ $etape > $n ? 'done' : ($etape === $n ? 'active' : '') }}">
                            <div class="dot">{{ $etape > $n ? '✓' : $n }}</div>
                            @lang('candidature.' . $cle)
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- état du paiement --}}
            @if($statutPaiement === 'valide')
                <div class="alert alert-success pay-alert text-center p-4 mb-3">
                    <div style="font-size:2.5rem;line-height:1;" class="mb-2">✅</div>
                    <h3 class="h4 mb-1">@lang('candidature.paiement_valide_titre')</h3>
                    <p class="mb-0">@lang('candidature.paiement_valide_texte')</p>
                </div>
            @elseif($statutPaiement === 'en_attente')
                <div class="alert alert-info pay-alert mb-3">
                    ⏳ <strong>@lang('candidature.paiement_en_attente_titre')</strong> —
                    @lang('candidature.paiement_en_attente_texte')
                </div>
            @elseif($statutPaiement === 'rejete')
                <div class="alert alert-danger pay-alert mb-3">
                    ⚠️ <strong>@lang('candidature.paiement_rejete_titre')</strong>
                    @if($candidature->paiement_commentaire)
                        <div class="mt-1">@lang('candidature.motif_refus') : {{ $candidature->paiement_commentaire }}</div>
                    @endif
                    <div class="mt-1">@lang('candidature.paiement_rejete_texte')</div>
                </div>
            @endif

            @if($statutPaiement !== 'valide')
            <div class="row g-3">
                {{-- 1. QR code + code Click --}}
                <div class="col-12 col-lg-5">
                    <div class="pay-qr h-100">
                        <p class="mb-3 fw-semibold" style="color:#fff;">@lang('candidature.paiement_scanner')</p>
                        <img src="{{ asset($paiement['qr_image']) }}" alt="QR code Click" class="mb-4">

                        <div class="label">@lang('candidature.paiement_code_marchand')</div>
                        <div class="pay-code my-1">{{ $paiement['click_code'] }}</div>
                        <button type="button" class="pay-btn-copy mt-1" data-copy="{{ $paiement['click_code'] }}">
                            📋 <span>@lang('candidature.paiement_copier')</span>
                        </button>
                    </div>
                </div>

                <div class="col-12 col-lg-7">
                    {{-- 2. instructions --}}
                    <div class="pay-card mb-3">
                        <h3 class="h5 fw-bold mb-2">📝 @lang('candidature.paiement_comment')</h3>
                        <ol class="pay-list">
                            <li><div>@lang('candidature.paiement_instr_1')</div></li>
                            <li><div>@lang('candidature.paiement_instr_2', ['code' => $paiement['click_code']])</div></li>
                            <li>
                                <div>
                                    @lang('candidature.paiement_instr_3')
                                    <span class="pay-ref">
                                        {{ $candidature->numero_candidature }}
                                        <button type="button" data-copy="{{ $candidature->numero_candidature }}" aria-label="@lang('candidature.paiement_copier')">📋</button>
                                    </span>
                                </div>
                            </li>
                            <li><div>@lang('candidature.paiement_instr_4')</div></li>
                            <li><div>@lang('candidature.paiement_instr_5')</div></li>
                        </ol>
                    </div>

                    {{-- 3. envoi de la capture --}}
                    <div class="pay-card">
                        <h3 class="h5 fw-bold mb-3">📤 @lang('candidature.paiement_envoyer_titre')</h3>

                        @if($capture && $statutPaiement === 'en_attente')
                            <div class="d-flex align-items-center gap-3 mb-2 p-3 rounded-3" style="background:#f3f6f8;">
                                @if($captureEstImage)
                                    <img src="{{ route('candidature.paiement.capture') }}" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:.5rem;flex:0 0 64px;">
                                @else
                                    <span style="font-size:2rem;">📄</span>
                                @endif
                                <div style="min-width:0;">
                                    <strong>@lang('candidature.paiement_capture_actuelle')</strong><br>
                                    <span class="pay-muted">{{ optional($candidature->paiement_soumis_at)->format('d/m/Y H:i') }}</span>
                                    — <a href="{{ route('candidature.paiement.capture') }}" target="_blank">@lang('candidature.paiement_voir')</a>
                                </div>
                            </div>
                            <p class="pay-muted mb-3">@lang('candidature.paiement_remplacer_aide')</p>
                        @endif

                        <form action="{{ route('candidature.paiement.store') }}" method="POST" enctype="multipart/form-data" id="form-paiement">
                            @csrf
                            <label class="pay-drop mb-3" id="zone-capture">
                                <input type="file" name="capture" id="input-capture" accept="image/*,application/pdf" class="d-none" required>
                                <div id="zone-vide">
                                    <div class="big mb-2">📸</div>
                                    <div class="fw-bold">@lang('candidature.paiement_choisir')</div>
                                    <div class="pay-muted" style="font-size:.92rem;">@lang('candidature.paiement_formats')</div>
                                </div>
                                <div id="zone-apercu" class="d-none">
                                    <img id="apercu-img" class="pay-preview d-none mb-2" alt="">
                                    <div id="apercu-nom" class="fw-bold" style="overflow-wrap:anywhere;"></div>
                                    <div class="pay-muted" style="font-size:.92rem;">@lang('candidature.paiement_changer_fichier')</div>
                                </div>
                            </label>
                            <button type="submit" class="pay-submit" id="btn-envoyer">
                                @lang('candidature.paiement_envoyer')
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @endif

            <div class="text-center mt-4">
                <a href="{{ route('candidature.espace') }}" class="btn btn-outline-secondary rounded-pill px-4 mb-2">@lang('candidature.paiement_retour_espace')</a>
                <a href="{{ route('candidature.deconnexion') }}" class="btn btn-link text-secondary mb-2">@lang('candidature.deconnexion')</a>
            </div>
        </div>
    </section>

    <script>
        (function () {
            // boutons "copier"
            document.querySelectorAll('[data-copy]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var texte = btn.getAttribute('data-copy');
                    var fini = function () {
                        var cible = btn.querySelector('span') || btn;
                        var avant = cible.textContent;
                        cible.textContent = @json(__('candidature.paiement_copie'));
                        setTimeout(function () { cible.textContent = avant; }, 1800);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(texte).then(fini);
                    } else {
                        var t = document.createElement('textarea');
                        t.value = texte; document.body.appendChild(t); t.select();
                        try { document.execCommand('copy'); } catch (e) {}
                        document.body.removeChild(t); fini();
                    }
                });
            });

            // aperçu de la capture + glisser-déposer
            var input = document.getElementById('input-capture');
            if (!input) { return; }
            var zone = document.getElementById('zone-capture');
            var afficher = function () {
                var f = input.files && input.files[0];
                if (!f) { return; }
                document.getElementById('zone-vide').classList.add('d-none');
                document.getElementById('zone-apercu').classList.remove('d-none');
                document.getElementById('apercu-nom').textContent = f.name;
                var img = document.getElementById('apercu-img');
                if (f.type.indexOf('image/') === 0) {
                    img.src = URL.createObjectURL(f);
                    img.classList.remove('d-none');
                } else {
                    img.classList.add('d-none');
                }
            };
            input.addEventListener('change', afficher);
            ['dragenter', 'dragover'].forEach(function (ev) {
                zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('drag'); });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('drag'); });
            });
            zone.addEventListener('drop', function (e) {
                if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; afficher(); }
            });
            document.getElementById('form-paiement').addEventListener('submit', function () {
                var b = document.getElementById('btn-envoyer');
                b.disabled = true;
                b.textContent = @json(__('candidature.paiement_envoi_en_cours'));
            });
        })();
    </script>
@endsection
