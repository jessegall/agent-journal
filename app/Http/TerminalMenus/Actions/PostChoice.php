<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Enums\MenuTarget;
use Override;

/**
 * Sends a choice made on a screen to the journal with the screen's values, and shows the screen it answers with where
 * the target says.
 */
final readonly class PostChoice extends ItemAction
{
    /**
     * @param  string  $address  The address of the screen the choice was made on.
     * @param  string  $screen  The screen's name, as the journal reads it.
     * @param  string  $button  What was chosen on it: a row, an option or a button.
     * @param  MenuTarget  $target  Where the screen the journal answers with is shown.
     */
    public function __construct(
        private string $address,
        private string $screen,
        private string $button,
        private MenuTarget $target = MenuTarget::Above,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'post_choice';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'address' => $this->address,
            'screen' => $this->screen,
            'button' => $this->button,
            'target' => $this->target->value,
        ];
    }
}
