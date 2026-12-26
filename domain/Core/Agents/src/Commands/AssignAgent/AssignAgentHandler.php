<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AssignAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Commands\RecordWorkMessage\RecordWorkMessageCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Generator;

#[Handles(AssignAgentCommand::class)]
final readonly class AssignAgentHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The receipt of the work: the first one for a repeated request, or a new one with the child linked to its parent.
     *
     * @param  AssignAgentCommand  $command
     * @param  Agent  $parent
     * @param  Agent  $child
     * @param  InboxContract  $inbox
     * @param  AssignmentReceiptData  $data
     * @return Generator<int, RecordWorkMessageCommand, mixed, AgentAssignment>
     */
    public function handle(
        AssignAgentCommand $command,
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
        $words = WorkWords::brief($brief->id);

        yield new RecordWorkMessageCommand($child->id, $words, $assignment->subject);

        return $assignment;
    }
}
