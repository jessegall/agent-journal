<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeTargetValidator;

/**
 * The statuses of the fixture's folders.
 */
enum FolderStatus: string
{
    case Ready = 'ready';
    case Removed = 'removed';
}
