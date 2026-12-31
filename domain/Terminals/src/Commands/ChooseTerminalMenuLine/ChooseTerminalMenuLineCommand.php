<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ChooseTerminalMenuLine;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Resources\TerminalMenuResource;

/**
 * Keeps the line a disposable agent chose of a menu, or leaves the menu to a person.
 *
 * @extends TerminalCommand<TerminalMenuResource>
 */
#[InternalCommand]
final readonly class ChooseTerminalMenuLineCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalMenuId
     * @param  Option<int>  $line  the number of the line, from 1; none for a person
     */
    public function __construct(
        #[Target(TerminalMenu::class)]
        public string $terminalMenuId,
        public Option $line = new None(),
    ) {}
}
