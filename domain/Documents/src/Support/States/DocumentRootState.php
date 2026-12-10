<?php

declare(strict_types=1);

namespace Domain\Documents\Support\States;

use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use Domain\Documents\Events\DocumentOpened;
use Domain\Documents\Support\States\StartPayloads\DocumentEditStart;
use Generator;

/**
 * @deprecated
 */
#[StateType('documents.root', schemaVersion: 1)]
final class DocumentRootState extends SessionRootState
{
    public function __construct(SessionStart $start, private readonly StateBuilder $states)
    {
        parent::__construct($start);
    }

    /**
     * @return Generator<int, AgentState>
     */
    public function onDocumentOpened(DocumentOpened $event): Generator
    {
        if ($event->author->isAgentOf($this->target->agentId)) {
            yield $this->states->make(new DocumentEditStart(
                $event->draftId,
                $event->number,
                $event->version,
            ));
        }
    }
}
