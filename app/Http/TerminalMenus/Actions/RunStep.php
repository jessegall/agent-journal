<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use Override;

/**
 * A step on the machine, run when its row or key is chosen: a script of the release, named by its path from the
 * release's root. A step that ends with 3 shows its screen again, such as Back on a confirmation it showed.
 */
abstract readonly class RunStep extends ItemAction
{
    /**
     * The step's script, by its path from the release's root.
     */
    abstract public function step(): string;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'step' => $this->step(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'run_step';
    }
}
