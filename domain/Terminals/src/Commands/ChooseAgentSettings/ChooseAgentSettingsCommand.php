<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ChooseAgentSettings;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Commands\TerminalCommand;

/**
 * Has an agent go on with the model, the effort and the account chosen on the menu of its terminal, from its next turn
 * on.
 *
 * @extends TerminalCommand<null>
 */
#[Atomic]
final readonly class ChooseAgentSettingsCommand extends TerminalCommand
{
    /**
     * @param  string  $agentId
     * @param  string  $model
     * @param  string  $effort
     * @param  Option<string>  $accountId  the id of an account, or StartSelection::MACHINE_LOGIN
     */
    public function __construct(
        public string $agentId,
        public string $model,
        public string $effort,
        public Option $accountId = new None(),
    ) {}
}
