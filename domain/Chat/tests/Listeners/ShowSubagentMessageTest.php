<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Listeners\ShowSubagentMessage;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowSubagentMessage::class)]
final class ShowSubagentMessageTest extends EngineTestCase
{
    use SeedsAccounts;

    private AgentResource $parent;

    private AgentResource $child;

    private string $chatId;

    private string $workId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');

        $this->parent = $this->agentOn($accountId);
        $this->child = $this->agentOn($accountId);

        $inboxes = $this->domain(InboxesApi::class);

        $this->chatId = $inboxes->create(label: 'Bike shop', members: [$user, $this->parent])->id;
        $this->workId = $inboxes->create(label: 'Texts', members: [$this->parent, $this->child])->id;

        $data = AssignmentReceiptData::new(InboxSubject::of($this->chatId), hash('sha256', 'a'), hash('sha256', 'b'));
        $assign = new AssignSubagentCommand($this->parent->id, $this->child->id, $this->workId, 'Write the texts.', $data);

        $this->asActor($this->parent, fn (): mixed => $this->dispatch($assign));
    }

    public function test_the_job_the_messages_and_the_report_stand_in_the_chat_in_their_order(): void
    {
        $this->write($this->parent, 'Start with German.');
        $this->write($this->child, 'All **five** are ready.');

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.text', 'Write the texts.')
            ->where('entries.items.0.subagentMessage.type', 'job')
            ->where('entries.items.0.subagentMessage.agentId', $this->child->id)
            ->where('entries.items.0.href', route('chats.subagents.show', [$this->chatId, $this->child->id]))
            ->where('entries.items.1.subagentMessage.isBySubagent', false)
            ->where('entries.items.2.subagentMessage.type', 'report')
            ->where('entries.items.2.author.name', $this->child->name)
            ->where('entries.items.2.html', static fn (string $html): bool => str_contains($html, '<strong>five</strong>'))
            ->where('subagentStates.0.agentId', $this->child->id)
            ->where('subagentStates.0.status', SubagentStatus::Finished->value));

        $this->assertFalse(ChatMark::query()->messageBoxes()->exists());
    }

    public function test_a_subagent_of_an_agent_without_a_chat_shows_in_no_chat(): void
    {
        $lonely = $this->agentOn($this->codexAccount('Other'));
        $marks = ChatMark::query()->count();
        $assign = new AssignSubagentCommand(
            $this->child->id,
            $lonely->id,
            $this->domain(InboxesApi::class)->create(label: 'Deep', members: [$this->child, $lonely])->id,
            'Read.',
            AssignmentReceiptData::new(InboxSubject::of($this->workId), hash('sha256', 'c'), hash('sha256', 'd')),
        );

        $this->asActor($this->child, fn (): mixed => $this->dispatch($assign));

        $this->assertSame($marks, ChatMark::query()->count());
    }

    private function write(Actor $writer, string $text): void
    {
        $this->travel(1)->seconds();

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($this->workId, $text));
    }
}
