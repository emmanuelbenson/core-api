<?php

return [
    /* Audience (route prefix) => database connection (role) */
    'db_roles' => [
        'public' => 'al_public',
        'vendor' => 'al_vendor',
        'admin' => 'al_admin',
        'webhooks' => 'al_system',
        'system' => 'al_system',
    ],

    /* Only these handlers may run on the elevated (al_system) connection. Every use is logged. */
    'elevated_handlers' => [
        // 'Checkout.ConfirmCheckout',
        // 'Payments.ProcessWebhook',
    ],

    /* Outbox */
    'outbox_lanes' => (int) env('OUTBOX_LANES', 16),

    /* Fixed per SDD 6.4: required header on non-GET requests */
    'client_header' => 'X-AL-Client',
];
