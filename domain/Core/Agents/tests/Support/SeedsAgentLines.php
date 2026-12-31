<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

/**
 * Agents that work one under another, from a chat of the signed-in user down.
 */
trait SeedsAgentLines
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * A chat of the signed-in user in which an agent works, and under that agent another that started a third; the
     * third works now.
     *
     * @return array{string, AgentResource} the id of the chat, and the third agent
     */
    private function agentTwoDownFromAChat(): array
    {
        $accountId = $this->codexAccount('Line');
        $main = $this->agentOn($accountId);
        $chatId = $this->openInbox('Shop', [$this->actor(), $main])->id;

        $this->workInRun($main, $chatId);

        [$child, $childInboxId] = $this->startedBy($main, $accountId, $chatId);

        $this->workInRun($child, $childInboxId);

        [$grandchild, $grandchildInboxId] = $this->startedBy($child, $accountId, $childInboxId);

        $this->workInRun($grandchild, $grandchildInboxId);

        return [$chatId, $grandchild];
    }

    /**
     * An agent the parent started from the chat it worked in, and the id of the chat of the two.
     *
     * @return array{AgentResource, string}
     */
    private function startedBy(AgentResource $parent, string $accountId, string $fromInboxId): array
    {
        $agent = $this->agentOn($accountId);
        $inbox = $this->openInbox('Work', [$parent, $agent]);
        $digest = hash('sha256', $agent->id);
        $data = AssignmentReceiptData::new(InboxSubject::of($fromInboxId), $digest, $digest);
        $command = new AssignAgentCommand($parent->id, $agent->id, $inbox->id, 'Draw the screens.', $data);

        $this->asActor($parent, fn () => $this->dispatch($command));

        return [$agent, $inbox->id];
    }
}
