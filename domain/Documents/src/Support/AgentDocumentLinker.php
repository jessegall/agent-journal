<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Documents\Models\Document;

/**
 * Links a document to the agents it was given to or that read it.
 */
final readonly class AgentDocumentLinker
{
    public function __construct(
        private AgentsApi $agents,
        private LinkReader $links,
        private CommandBus $commands,
    ) {}

    /**
     * Links the document to each of the actors that is an agent and is not linked to it yet.
     */
    public function link(string $documentId, string ...$actorIds): void
    {
        $document = RecordReference::to(Document::class, $documentId);

        foreach ($this->agents->findMany(AgentFilters::forActors(array_values($actorIds))) as $agent) {
            $reader = RecordReference::to(Agent::class, $agent->id);

            if (! $this->links->isLinked($reader, $document)) {
                $this->commands->dispatch(new CreateLinkCommand($reader->toText(), $document->toText()));
            }
        }
    }
}
