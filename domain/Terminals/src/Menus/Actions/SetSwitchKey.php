<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus\Actions;

use App\Http\TerminalMenus\Actions\ItemAction;
use Override;

/**
 * Makes the function key of that name, or off, the key that switches between a running driver and its settings.
 */
final readonly class SetSwitchKey extends ItemAction
{
    public function __construct(private string $key) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'set_switch_key';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return ['key' => $this->key];
    }
}
