<?php

declare(strict_types=1);

namespace App\Agents\Commands\NotifyAgent;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Events\TurnWorkArrived;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;

/**
 * Gives the notice to the agent's live session once the action commits; an agent with no live session gets none.
 */
final readonly class NotifyAgentHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AgentResolver<Option<Agent>>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind]
        private AgentResolver $agent,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, bool>
     */
    public function handle(NotifyAgentCommand $command): Generator
    {
        $session = $this->agent->resolve()->flatMap(self::liveSessionOf(...));

        if ($session->isEmpty()) {
            return false;
        }

        $arrived = new TurnWorkArrived($command->agentId, $session->get()->id, "notice:{$command->key}", $command->text);

        yield $this->afterCommit($arrived);

        return true;
    }

    /**
     * @return Option<AgentSession>
     */
    private static function liveSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession);
    }
}
