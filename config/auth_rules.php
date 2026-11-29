<?php
// /opt/lampp/htdocs/siga-edu/config/auth_rules.php
return [
    'require_approval_on_register' => true,
    'default_status_on_register' => 'pendiente_aprobacion',
    'allowed_registration_types' => [
        'estudiante',
        'docente',
        'administrativo',
        'obrero',
        'pasante',
        'suplente',
    ],
];