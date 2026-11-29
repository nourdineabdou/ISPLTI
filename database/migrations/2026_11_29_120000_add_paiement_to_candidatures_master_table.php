<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paiement des frais d'inscription par les candidats acceptés (wallet Click).
     * La capture elle-même est stockée dans documents_candidature
     * (type_document = 'capture_paiement').
     *
     * paiement_statut : null (rien envoyé) | en_attente | valide | rejete
     */
    public function up(): void
    {
        Schema::table('candidatures_master', function (Blueprint $table) {
            $table->string('paiement_statut', 20)->nullable()->after('commentaire_admin');
            $table->dateTime('paiement_soumis_at')->nullable()->after('paiement_statut');
            $table->dateTime('paiement_valide_at')->nullable()->after('paiement_soumis_at');
            $table->text('paiement_commentaire')->nullable()->after('paiement_valide_at');
        });
    }

    public function down(): void
    {
        Schema::table('candidatures_master', function (Blueprint $table) {
            $table->dropColumn(['paiement_statut', 'paiement_soumis_at', 'paiement_valide_at', 'paiement_commentaire']);
        });
    }
};
