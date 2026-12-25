<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Mcp\Tools\CreateManyMessagesTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\BulkMessageSender;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateManyMessagesTool::class)]
final class CreateManyMessagesToolTest extends EngineTestCase
{
    use SeedsAssignments;

    private const string BODY = 'The main branch moved: merge it.';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_more_than_the_limit_or_nobody_is_refused(): void
    {
        [$parent] = $this->assignedFamily();
        $limit = BulkMessageSender::RECIPIENTS_LIMIT;
        $many = array_map(static fn (): string => (string) Str::ulid(), range(0, $limit));

        $this->send($parent, ['to' => $many])
            ->assertHasErrors([AgentRefused::tooManyRecipients($limit + 1, $limit)->getMessage()]);

        $this->send($parent, [])->assertHasErrors([AgentRefused::recipientsUnclear()->getMessage()]);
        $this->assertSame(0, $this->sentBy($parent));
    }

    public function test_only_the_subagents_at_work_get_it_and_one_that_was_done_lately_is_named(): void
    {
        [$parent, $done, $doneInboxId] = $this->assignedFamily();
        $working = $this->childOf($parent);
        $dismissed = $this->childOf($parent);

        Agent::query()->whereKey($dismissed->id)->update(['is_dismissed' => true]);
        $this->asActor($done, fn (): string => $this->write($doneInboxId, 'The routes are ready.'));

        $this->send($parent, ['subagents' => true])
            ->assertHasNoErrors()
            ->assertSee([
                "\"sent\":[{\"name\":\"{$working->name}\"",
                "\"leftOut\":[{\"agent\":\"{$done->name}\"",
                __('agents.bulk_message.over'),
            ])
            ->assertDontSee($dismissed->name);

        $this->assertSame(1, $this->sentBy($parent));

        $this->travel(2)->days();

        $this->send($parent, ['subagents' => true])->assertHasNoErrors()->assertDontSee($done->name);
    }

    public function test_those_that_are_named_get_it_once_and_a_refused_one_stops_no_other(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $dismissed = $this->childOf($parent);
        $other = $this->childOf($parent);

        Agent::query()->whereKey($dismissed->id)->update(['is_dismissed' => true]);

        $call = [
            'to' => [$child->id, $dismissed->id, $parent->id, $other->id, $child->id],
            'requestKey' => 'merge-main',
        ];

        $this->send($parent, $call)
            ->assertHasNoErrors()
            ->assertSee([
                $child->name,
                $other->name,
                "{\"agent\":\"{$dismissed->id}\",\"reason\":\"".AgentRefused::messageToDismissed()->getMessage(),
                "{\"agent\":\"{$parent->id}\",\"reason\":",
            ]);

        $this->assertSame(2, $this->sentBy($parent));

        $this->send($parent, $call)->assertHasNoErrors();
        $this->assertSame(2, $this->sentBy($parent));

        $this->send($parent, [...$call, 'requestKey' => 'merge-main-again'])->assertHasNoErrors();
        $this->assertSame(4, $this->sentBy($parent));
    }

    /**
     * The answer to the agent that sends the message.
     *
     * @param  AgentResource  $sender
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    private function send(AgentResource $sender, array $arguments): TestResponse
    {
        return $this->asActor(
            $sender,
            static fn (): TestResponse => JournalServer::tool(
                CreateManyMessagesTool::class,
                ['body' => self::BODY, ...$arguments],
            ),
        );
    }

    /**
     * How many messages with the text the agent wrote.
     */
    private function sentBy(AgentResource $sender): int
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::all()->writtenWith($sender->actorId(), self::BODY)->first(10))
            ->count();
    }
}
