<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use Domain\Chat\Broadcasts\CardBadgeShown;
use Domain\Chat\Broadcasts\ChildStateShown;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Listeners\ShowWorkMessage;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowWorkMessage::class)]
final class ShowWorkMessageOfDomainsTest extends EngineTestCase
{
    use OpensCards;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');

        $this->parent = $this->agentOn($accountId);
        $this->child = $this->agentOn($accountId);

        $this->chatId = $this->openInbox('Bike shop', [$user, $this->parent])->id;
        $this->workId = $this->openInbox('Texts', [$this->parent, $this->child])->id;

        $data = AssignmentReceiptData::new(InboxSubject::of($this->chatId), hash('sha256', 'a'), hash('sha256', 'b'));

        $assign = new AssignAgentCommand(
            $this->parent->id,
            $this->child->id,
            $this->workId,
            'Write the texts.',
            $data,
        );

        $this->asActor($this->parent, fn (): mixed => $this->dispatch($assign));
    }

    private AgentResource $child;

    private string $chatId;

    private string $workId;

    public function test_the_chat_shows_who_the_child_is_waiting_for(): void
    {
        $this->sendChildQuestion();

        $this->get(route('chats.show', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.message.state.status', WorkStatus::Waiting->value)
            ->where('entries.items.0.message.state.label', $this->waitLabel())
            ->where('cardBadges.subagents.count', 1)
            ->where('cardBadges.subagents.needsViewer', true));
    }

    public function test_the_state_and_the_badge_come_along_once_the_child_waits(): void
    {
        $page = $this->get(route('chats.show', $this->chatId))->viewData('page');

        Event::fake([ChildStateShown::class, CardBadgeShown::class]);

        $this->sendChildQuestion();

        $signal = 'StartedAgentWorkEvent@'.InboxSubject::of($this->chatId);
        $viewerId = $this->current()->actor()->actorId();

        $this->assertNotContains('.'.$signal, $page['liveProps']['cardBadges']['listeners'][0]['events']);
        $this->assertNotContains('.'.$signal, $page['liveProps']['newestEntries']['listeners'][0]['events']);

        Event::assertDispatched(
            ChildStateShown::class,
            fn (ChildStateShown $sent): bool => $sent->state->agentId === $this->child->id
                && $sent->state->status->is(WorkStatus::Waiting)
                && in_array($viewerId, $sent->viewerIds, true),
        );

        Event::assertDispatched(
            CardBadgeShown::class,
            fn (CardBadgeShown $sent): bool => $sent->inboxId === $this->chatId
                && $sent->badge->needsViewer
                && in_array($viewerId, $sent->viewerIds, true),
        );

    }

    public function test_the_card_shows_that_the_child_is_waiting_for_its_viewer(): void
    {
        $this->sendChildQuestion();

        $item = $this->cardIn($this->chatId, StartedAgentsCard::class)['items']['items'][0];

        $this->assertSame(__('chat.pages.started_agents.needs_you'), $item['line']);
        $this->assertSame(IconStatus::Waiting->value, $item['iconStatus']);
    }

    public function test_the_view_of_the_child_shows_who_it_is_waiting_for(): void
    {
        $this->sendChildQuestion();

        $this->get(route('chats.subagents.show', [$this->chatId, $this->child->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('child.reader.state.label', $this->waitLabel())
                ->where('child.reader.state.tone', StateTone::Warn->value));
    }

    /**
     * Sends a question of the child agent to the user and ends its turn.
     */
    private function sendChildQuestion(): void
    {
        $token = DriverRun::hashOf('asking-child');
        $open = new CreateDriverRunCommand($this->child->actorId, $this->workId, $token, AppServerDriver::class);
        $run = $this->dispatch($open);

        $this->app->make(CurrentRun::class)->enter($run);

        $question = CreateQuestionData::new('Which language comes first?', 'We can start with German or Dutch.');

        $this->asActor($this->child, fn () => $this->dispatch(new CreateQuestionCommand($question)));

        $this->dispatch(new EndDriverRunCommand($run->id));
    }

    /**
     * How a child agent that waits for the user is named.
     */
    private function waitLabel(): string
    {
        return __('agents.work_status.wait.agent', ['name' => $this->current()->actor()->name()]);
    }
}
