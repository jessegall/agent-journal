<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use Override;

/**
 * Chooses the linked journal of that name, which the host's journal command then talks to.
 */
final readonly class ChooseServer extends ItemAction
{
    public function __construct(private string $server) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'choose_server';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'server' => $this->server,
        ];
    }
}
