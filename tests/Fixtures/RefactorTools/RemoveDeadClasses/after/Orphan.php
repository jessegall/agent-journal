<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveDeadClasses;

/**
 * A class nothing uses, which lies outside app and the domains, so the tool never deletes it.
 */
final class Orphan
{
    public function name(): string
    {
        return 'orphan';
    }
}
