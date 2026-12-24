<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Shell\Contracts\ProcessHost;
use Override;

/**
 * The journal as what a process runs in.
 */
final readonly class JournalHost implements ProcessHost
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function processLauncher(): string
    {
        return JournalProcessLauncher::class;
    }
}
