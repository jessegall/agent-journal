<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use Override;

/**
 * Deletes an unfinished install after one question, so a new one starts in its folder.
 */
final readonly class StartOver extends ItemAction
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'start_over';
    }
}
