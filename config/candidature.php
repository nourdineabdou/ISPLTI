<?php

return [
    // Paiement des frais par les candidats master acceptés
    'paiement' => [
        // code marchand du wallet Click (le QR code est dans public/clique.jpeg)
        'click_code' => env('CANDIDATURE_CLICK_CODE', '047510'),
        // montant à payer, affiché au candidat (modifiable dans .env)
        'montant' => env('CANDIDATURE_FRAIS_MONTANT', '2000 MRU'),
        'qr_image' => 'clique.jpeg',
    ],
];
