<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Domain\Chat\Models\DockEntry;

/**
 * The names a parent's generated change methods take for a child where the plain createX and deleteX do not read as
 * the action: by child model, the name of its create method and of its delete method.
 */
final class RelationChangeNames
{
    /**
     * @var array<class-string, array{create: string, delete: string}>
     */
    public const array NAMES = [
        DockEntry::class => [
            'create' => 'dock',
            'delete' => 'undock',
        ],
    ];
}
