<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AssignSubagent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Generator;

#[Handles(AssignSubagentCommand::class)]
final readonly class AssignSubagentHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The receipt of the work: the first one for a repeated request, or a new one with the child linked to its parent.
     *
     * @param  AssignSubagentCommand  $command
     * @param  Agent  $parent
     * @param  Agent  $child
     * @param  InboxContract  $inbox
     * @param  AssignmentReceiptData  $data
     * @return Generator<int, RecordSubagentMessageCommand, mixed, AgentAssignment>
     */
    public function handle(
        AssignSubagentCommand $command,
        Agent $parent,
        Agent $child,
        InboxContract $inbox,
        AssignmentReceiptData $data,
    ): Generator {
        foreach ($parent->recallAssignment($data->requestDigest, $data->inputDigest) as $assignment) {
            return $assignment;
        }

        $child->linkTo($parent, FamilyLink::journal($data));

        $brief = $this->inboxes->send($command->inboxId, $command->work);

        $assignment = AgentAssignment::create($parent, $child, $inbox, $brief, $data);
        $words = SubagentWords::brief($brief->id);

        yield new RecordSubagentMessageCommand($child->id, $words, $assignment->subject);

        return $assignment;
    }
}
