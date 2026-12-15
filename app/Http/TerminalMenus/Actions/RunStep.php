<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\EnterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * A step on the machine, run when its row or key is chosen: a script of the release, named by its path from the
 * release's root. A step that ends with 3 shows its screen again, such as Back on a question it asked.
 */
abstract readonly class RunStep extends MenuAction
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function verb(): string
    {
        return __('core.terminal_menus.actions.choose');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): MenuKey
    {
        return new EnterKey();
    }
}
