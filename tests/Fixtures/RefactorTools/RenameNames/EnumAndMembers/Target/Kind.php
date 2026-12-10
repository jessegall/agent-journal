<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\EnumAndMembers\Target;

/**
 * The kinds of a call.
 */
enum Kind: string
{
    case Read = 'read';
    case Write = 'write';
}
