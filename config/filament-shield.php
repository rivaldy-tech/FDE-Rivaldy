<?php

declare(strict_types=1);

return [
    'super_admin' => ['enabled' => false, 'name' => 'super_admin', 'define_via_gate' => false],
    'panel_user' => ['enabled' => false, 'name' => 'panel_user'],
    'permissions' => ['separator' => ':', 'case' => 'pascal', 'generate' => true, 'format_custom_permission_keys' => true],
];
