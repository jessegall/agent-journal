<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\FinishTerminalMenu;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Enums\MenuResult;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Resources\TerminalMenuResource;

/**
 * Keeps whether the chosen line of a menu helped in the terminal of the run.
 *
 * @extends TerminalCommand<TerminalMenuResource>
 */
#[InternalCommand]
final readonly class FinishTerminalMenuCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalMenu::class)]
        public string $terminalMenuId,
        public RunOrigin $origin,
        public MenuResult $result,
    ) {}
}
