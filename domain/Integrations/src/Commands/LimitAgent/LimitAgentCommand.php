<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\LimitAgent;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\ChatAccountAccess;

/**
 * Sets which services an agent may use and how, in the place of its list before; without a list it uses what its chats
 * allow.
 *
 * @extends Command<bool>
 */
#[InternalCommand]
final readonly class LimitAgentCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $agentId
     * @param  Option<array<string, ChatAccountAccess>>  $accesses  by the id of the account
     */
    public function __construct(public string $agentId, public Option $accesses = new None()) {}
}
