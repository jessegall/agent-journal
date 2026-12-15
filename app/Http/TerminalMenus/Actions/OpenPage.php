<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use Override;

/**
 * Shows a page of the journal's address and opens it in the browser once the user agrees.
 */
final readonly class OpenPage extends ItemAction
{
    /**
     * @param  string  $address  The page's whole address.
     */
    public function __construct(private string $address) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'open_page';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'address' => $this->address,
        ];
    }
}
