<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ForgetTerminalMenu;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalMenu;

/**
 * Forgets a menu no disposable agent gave an answer about, so it can be asked about when it shows again.
 *
 * @extends TerminalCommand<null>
 */
#[InternalCommand]
final readonly class ForgetTerminalMenuCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalMenu::class)]
        public string $terminalMenuId,
    ) {}
}
