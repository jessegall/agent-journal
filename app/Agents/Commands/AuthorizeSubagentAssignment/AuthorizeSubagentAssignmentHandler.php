<?php

declare(strict_types=1);

namespace App\Agents\Commands\AuthorizeSubagentAssignment;

use App\Agents\Exceptions\SubagentAssignmentRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\SubagentAssignment;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\InboxMember;
use App\Messages\Models\Message;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;

final readonly class AuthorizeSubagentAssignmentHandler implements CommandHandler
{
    /**
     * How long an assignment lets its root delegate, from the owner's authorization.
     */
    private const int ASSIGNMENT_MINUTES = 60;

    /**
     * @throws SubagentAssignmentRefused
     */
    public function handle(AuthorizeSubagentAssignmentCommand $command): string
    {
        $owner = $command->dispatchedBy();
        $root = Agent::findLockedById($command->agentId);
        $message = Message::query()->findOrFail($command->messageId);

        if (! $message->sender->isSameAs($owner)) {
            throw SubagentAssignmentRefused::notYourMessage($message->id);
        }

        if (! InboxMember::isAttached($message->inbox_id, ActorReference::forAgent($root->id))) {
            throw SubagentAssignmentRefused::outsideTheConversation($message->id, $root->id);
        }

        $earlier = SubagentAssignment::findOfRootAndMessage($root->root_id, $message->id);

        if ($earlier !== null) {
            return $earlier->id;
        }

        $open = SubagentAssignment::findLockedOpenOf($root->root_id);

        if ($open !== null) {
            throw SubagentAssignmentRefused::anotherOpen($root->id, $open->id);
        }

        $deadline = CarbonImmutable::now()->addMinutes(self::ASSIGNMENT_MINUTES);

        return SubagentAssignment::create($owner, $root, $message->id, $deadline)->id;
    }
}
