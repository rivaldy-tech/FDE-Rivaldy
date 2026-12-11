<?php

declare(strict_types=1);

return [
    'models' => [
        'role' => App\Models\Role::class,
        'permission' => Spatie\Permission\Models\Permission::class,
    ],
    'register_octane_reset_listener' => true,
];
