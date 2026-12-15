<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus\Actions;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Keys\NamedKey;
use Override;

/**
 * Goes back from the settings to the program the terminal runs, on the switch key the person chose.
 */
final readonly class ReturnToProgram extends MenuAction
{
    public function __construct(private string $program, private string $switchKey) {}

    #[Override]
    public function name(): string
    {
        return 'return_to_program';
    }

    #[Override]
    public function label(): string
    {
        return __('terminals.menus.settings.back_to', ['program' => $this->program]);
    }

    #[Override]
    public function key(): MenuKey
    {
        return new NamedKey($this->switchKey);
    }
}
