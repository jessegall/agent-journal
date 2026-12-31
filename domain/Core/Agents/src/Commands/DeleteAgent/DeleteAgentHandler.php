<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DeleteAgent;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Events\ActorRetired;
use Domain\Core\Agents\Contracts\DeletedAgentExtension;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentWorkEnder;
use Generator;

#[Handles(DeleteAgentCommand::class)]
final readonly class DeleteAgentHandler extends CommandHandler
{
    public function __construct(private AgentWorkEnder $ender, private Journal $journal) {}

    /**
     * Deletes the agent, and ends the processes and runs it still had open. It goes offline at once, so its container
     * goes too. Its actor stays, without what it kept to work with.
     *
     * @param  Agent  $agent
     * @param  DeleteAgentData  $data
     * @return Generator<int, AtomicCommandBatch|StopProcessCommand|EndDriverRunCommand|MarkActorOfflineCommand|ActorRetired>
     */
    public function handle(Agent $agent, DeleteAgentData $data): Generator
    {
        $ending = $this->ender->commandsFor($agent->actor_id, StopReason::AgentDeleted);

        $parentActorId = $agent->findParent()->map(static fn (Agent $parent): string => $parent->actor_id);
        $childActorIds = $agent->children()->getQuery()->textsOf('actor_id');

        $agent->deleteWith($data);

        yield new AtomicCommandBatch($this->keptOf($agent->actor_id, $childActorIds, $parentActorId));

        foreach ($ending as $command) {
            yield $command;
        }

        yield new ActorRetired($agent->actor_id);
    }

    /**
     * What the other parts of the journal keep of the deleted agent, run in the transaction that deletes it.
     *
     * @param  string  $actorId
     * @param  list<string>  $childActorIds
     * @param  Option<string>  $parentActorId
     * @return Generator<int, BusMessage, mixed, void>
     */
    private function keptOf(
        string $actorId,
        array $childActorIds,
        Option $parentActorId = new None(),
    ): Generator
    {
        foreach ($this->journal->extensions()->implementing(DeletedAgentExtension::class)->make() as $extension) {
            yield from $extension->commandsFor($actorId, $childActorIds, $parentActorId);
        }
    }
}
