<x-layouts.main
    :title="$title"
>
    <div class="card datatable-container">
        <div class="card-header">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="statut_filter">Statut</label>
                    <select
                        id="statut_filter"
                        name="statut_filter"
                        class="form-control select2"
                        data-filter="statut"
                    >
                        <option value="">Tous</option>
                        <option value="brouillon">Brouillon</option>
                        <option value="soumis">Soumis</option>
                        <option value="en_cours">En cours</option>
                        <option value="accepte">Accepté</option>
                        <option value="refuse">Refusé</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="paiement_filter">Paiement</label>
                    <select
                        id="paiement_filter"
                        name="paiement_filter"
                        class="form-control select2"
                        data-filter="paiement"
                    >
                        <option value="">Tous</option>
                        <option value="en_attente">À vérifier</option>
                        <option value="valide">Payé</option>
                        <option value="rejete">Rejeté</option>
                        <option value="aucun">Accepté, non payé</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-container">
                <table
                    class="table table-striped table-bordered w-100"
                    data-url="{{ route('candidatures.index') }}"
                    data-column='numero_candidature,nom,prenom,master,email,statut,paiement,action'
                >
                    <thead>
                    <tr>
                        <td>N°</td>
                        <td>Nom</td>
                        <td>Prénom</td>
                        <td>Master</td>
                        <td>Email</td>
                        <td>Statut</td>
                        <td>Paiement</td>
                        <td>{{ __("system.action") }}</td>
                    </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.main>
