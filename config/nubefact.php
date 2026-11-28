<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Nubefact / SUNAT
    |--------------------------------------------------------------------------
    |
    | Nubefact recibe un JSON por cada comprobante a emitir. La RUTA y el TOKEN
    | se obtienen desde el panel de Nubefact (Integración vía JSON).
    |
    */

    'enabled' => (bool) env('NUBEFACT_ENABLED', true),

    'ruta' => env('NUBEFACT_RUTA'),

    'token' => env('NUBEFACT_TOKEN'),

    'base_url' => env('NUBEFACT_BASE_URL', 'https://api.nubefact.com/api/v1'),

    'timeout' => (int) env('NUBEFACT_TIMEOUT', 30),

    'igv_percentage' => (float) env('NUBEFACT_IGV_PERCENTAGE', 18),

    'boleta_document_required_from' => (float) env('NUBEFACT_BOLETA_DOCUMENT_FROM', 700),

    'currency' => env('NUBEFACT_CURRENCY', 'PEN'),

    'send_to_customer' => (bool) env('NUBEFACT_SEND_TO_CUSTOMER', false),

    'series' => [
        'factura' => env('NUBEFACT_SERIE_FACTURA', 'F001'),
        'boleta' => env('NUBEFACT_SERIE_BOLETA', 'B001'),
    ],
];
