<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\AttachDocumentEditWork;

use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Support\States\StartPayloads\DocumentEditStart;

/**
 * An agent's draft goes on its running stacks; a user's draft keeps no state.
 */
final readonly class AttachDocumentEditWorkHandler extends DocumentCommandHandler
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(AttachDocumentEditWorkCommand $command): void
    {
        if ($command->author->isAgent()) {
            $edit = $this->states->make(new DocumentEditStart($command->draftId, $command->number, $command->version));
            $this->stacks->pushFor($command->author, $edit);
        }
    }
}
