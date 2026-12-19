<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AssignSubagent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;

#[Handles(AssignSubagentCommand::class)]
final readonly class AssignSubagentHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The receipt of the work: the first one for a repeated request, or a new one with the child linked to its parent.
     */
    public function handle(
        AssignSubagentCommand $command,
        Agent $parent,
        Agent $child,
        InboxContract $inbox,
        AssignmentReceiptData $data,
    ): AgentAssignment {
        foreach ($parent->recallAssignment($data) as $assignment) {
            return $assignment;
        }

        $brief = $this->inboxes->messageHeaders(MessageFilters::inInbox($command->inboxId)->only($command->messageId));

        $child->linkTo($parent, FamilyLink::journal($data));

        return AgentAssignment::create($parent, $child, $inbox, $brief->firstOrFail(), $data);
    }
}
