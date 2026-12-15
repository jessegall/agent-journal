<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Enums\MenuTarget;
use Override;

/**
 * Reads the screen at an address of the journal and shows it where the target says.
 */
final readonly class FetchMenu extends ItemAction
{
    /**
     * @param  string  $address  The screen's address within the journal.
     * @param  MenuTarget  $target  Where the screen is shown.
     */
    public function __construct(
        private string $address,
        private MenuTarget $target = MenuTarget::Above,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'fetch_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'address' => $this->address,
            'target' => $this->target->value,
        ];
    }
}
