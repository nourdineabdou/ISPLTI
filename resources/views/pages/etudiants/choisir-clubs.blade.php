
<x-layouts.main :title="'Choisir mes clubs'">

<div class="container py-4">

    {{-- En-tête --}}
    <div class="mb-4">
        <h3 class="fw-bold text-primary">
            <i class="bi bi-people-fill me-2"></i>
            Les clubs de l'institut
        </h3>

        <p class="text-muted">
            Choisissez les clubs auxquels vous souhaitez participer.
            Vous pouvez sélectionner un ou deux clubs maximum.
        </p>
    </div>

    {{-- Messages --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Informations étudiant --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="text-primary fw-bold">
                {{ $etudiant->nom_fr }}
            </h5>

            <span class="text-muted">
                Matricule : {{ $etudiant->nodos }}
            </span>
        </div>
    </div>

    <form method="POST"
          action="{{ route('etudiants.clubs.enregistrer') }}"
          id="clubsForm">

        @csrf

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-primary mb-0">
                Choisissez vos clubs
            </h5>

            <span class="badge bg-primary fs-6">
                <span id="selectedCount">{{ count($mesClubsIds) }}</span> / 2
            </span>
        </div>

        <div class="row g-3">

            @foreach($clubs as $club)

                @php
                    $checked = in_array($club->id, old('clubs', $mesClubsIds));
                @endphp

                <div class="col-12 col-md-6 col-lg-4">

                    <label class="card shadow-sm h-100 club-card
                        {{ $checked ? 'border-primary' : '' }}"
                        style="cursor:pointer;">

                        <div class="card-body text-center p-4">

                            <i class="bi bi-people-fill text-primary"
                               style="font-size:45px;"></i>

                            <h5 class="fw-bold text-primary mt-3"
                                dir="rtl">
                                {{ $club->libellet }}
                                <br>
                                 {{ $club->libelletAr }}
                            </h5>

                            <div class="form-check d-flex justify-content-center mt-3">
                                <input
                                    type="checkbox"
                                    name="clubs[]"
                                    value="{{ $club->id }}"
                                    class="form-check-input club-checkbox me-2"
                                    {{ $checked ? 'checked' : '' }}>

                                <span class="fw-bold">
                                    Sélectionner ce club
                                </span>
                            </div>

                        </div>

                    </label>

                </div>

            @endforeach

        </div>

        <div class="alert alert-info mt-4">
            <i class="bi bi-info-circle me-2"></i>
            Vous pouvez rejoindre un seul club ou deux clubs au maximum.
        </div>

        <div class="d-flex justify-content-between flex-wrap gap-2">

            <a href="{{ url()->previous() }}"
               class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i>
                Retour
            </a>

            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-check-circle me-2"></i>
                Enregistrer mes choix
            </button>

        </div>

    </form>

</div>

<style>
    .club-card {
        transition: all .2s ease;
        border: 1px solid #dee2e6;
    }

    .club-card:hover {
        border-color: #0d6efd;
        transform: translateY(-3px);
    }

    .club-card:has(.club-checkbox:checked) {
        border: 2px solid #0d6efd !important;
        background: #f0f6ff;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const checkboxes = document.querySelectorAll('.club-checkbox');
    const counter = document.getElementById('selectedCount');
    const form = document.getElementById('clubsForm');

    function updateSelection() {
        const checked = document.querySelectorAll(
            '.club-checkbox:checked'
        );

        counter.textContent = checked.length;

        checkboxes.forEach(function (checkbox) {
            checkbox.disabled = !checkbox.checked && checked.length >= 2;
        });
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateSelection);
    });

    form.addEventListener('submit', function (e) {
        const checked = document.querySelectorAll(
            '.club-checkbox:checked'
        );

        if (checked.length < 1 || checked.length > 2) {
            e.preventDefault();
            alert('Veuillez sélectionner un ou deux clubs maximum.');
        }
    });

    updateSelection();

});
</script>

</x-layouts.main>
