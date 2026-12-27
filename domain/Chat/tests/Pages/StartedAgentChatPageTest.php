<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Http\Pages\StartedAgentChatPage;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartedAgentChatPage::class)]
final class StartedAgentChatPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_it_shows_what_the_two_agents_wrote_each_other(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $parent = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $chatId = $this->inboxWith($user, $parent)->id;
        $inboxId = $this->inboxWith($parent, $child)->id;
        $receipt = AssignmentReceiptData::new(InboxSubject::of($chatId), hash('sha256', 'a'), hash('sha256', 'b'));
        $assign = new AssignAgentCommand($parent->id, $child->id, $inboxId, 'Read the routes.', $receipt);

        Queue::fake();

        $this->asActor($parent, fn () => $this->dispatch($assign));
        $this->asActor($child, fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Which routes?'));

        $address = route('chats.subagents.chat', [$chatId, $child->id]);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('childTab', 'chat')
            ->has('childMessages', 2)
            ->where('childMessages.1.text', 'Which routes?')
            ->where('childMessages.1.isByAssignee', true)
            ->missing('childOverview'));
    }
}
