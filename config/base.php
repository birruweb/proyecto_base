<?php

// Se leen aquí y no con env() en el código, porque env() deja de
// funcionar fuera de config/ cuando corres "php artisan config:cache".
return [
    'admin' => [
        'usuario' => env('ADMIN_USUARIO', 'admin'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Pide cambiar la contraseña al entrar si la puso otra persona.
    'cambiar_password_temporal' => env('CAMBIAR_PASSWORD_TEMPORAL', true),
];
