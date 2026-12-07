<?php

declare(strict_types=1);
use Domain\Chat\Models\DockEntry;

/**
 * The names a parent's generated change methods take for a child, where the plain createX and deleteX do not read as
 * the action: by child model, the name of its create method and of its delete method.
 */

return [
    DockEntry::class => [
        'create' => 'dock',
        'delete' => 'undock',
    ],
];
