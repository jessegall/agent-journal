<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\LetterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Opens the address the screen shows in the browser.
 */
final readonly class OpenInBrowser extends MenuAction
{
    /**
     * @param  string  $value  The name of the screen's value that holds the address.
     */
    public function __construct(private string $value) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'value' => $this->value,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'open_in_browser';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __('core.terminal_menus.actions.open_in_browser');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): MenuKey
    {
        return new LetterKey('o');
    }
}
