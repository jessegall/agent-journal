<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Keys\LetterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use Override;

/**
 * Shows or hides the last lines the work printed; the installer names which in its values.
 */
final readonly class ToggleLog extends MenuAction
{
    #[Override]
    public function name(): string
    {
        return 'toggle_details';
    }

    #[Override]
    public function label(): string
    {
        return '{state.details_label}';
    }

    #[Override]
    public function key(): MenuKey
    {
        return new LetterKey('d');
    }
}
