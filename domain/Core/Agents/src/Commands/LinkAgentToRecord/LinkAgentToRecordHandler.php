<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\LinkAgentToRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Models\Agent;

#[Handles(LinkAgentToRecordCommand::class)]
final readonly class LinkAgentToRecordHandler extends CommandHandler
{
    public function __construct(private LinkReader $links, private CommandBus $commands) {}

    /**
     * Links the agent of the actor to the record, unless it is linked already.
     */
    public function handle(LinkAgentToRecordCommand $command): void
    {
        foreach (Agent::query()->forActorId($command->actorId)->option() as $agent) {
            $reader = RecordReference::of($agent);

            if (! $this->links->isLinked($reader, $command->record)) {
                $this->commands->dispatch(new CreateLinkCommand($reader->toText(), $command->record->toText()));
            }
        }
    }
}
