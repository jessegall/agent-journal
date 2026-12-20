<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\States\SubagentState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Illuminate\Support\Facades\Queue;
use Override;

#[StateTest(SubagentState::class)]
final class SubagentStateTest extends EngineTestCase
{
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_a_turn_in_the_assignment_inbox_starts_with_the_brief(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();

        $brief = __('agents.prompts.subagent_brief', [
            'inbox' => $inboxId,
            'number' => 1,
        ]);

        $this->openRun($child, $inboxId);

        $this->assertStringContainsString($brief, $this->sessionStartOf($child)->context->getOrElse(''));
    }

    public function test_a_turn_about_another_subject_gets_no_brief(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();

        $brief = __('agents.prompts.subagent_brief', [
            'inbox' => $inboxId,
            'number' => 1,
        ]);

        $this->openRun($child, '8');

        $this->assertStringNotContainsString($brief, $this->sessionStartOf($child)->context->getOrElse(''));
    }

    public function test_a_reply_to_the_newest_message_ends_the_assignment_and_starts_no_turn_of_the_parent(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $followUpId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));

        $followUp = __('agents.prompts.subagent_brief', [
            'inbox' => $inboxId,
            'number' => 2,
        ]);

        $this->openRun($child, $inboxId);

        $this->assertStringContainsString($followUp, $this->sessionStartOf($child)->context->getOrElse(''));

        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $followUpId));

        $this->assertStringNotContainsString($followUp, $this->sessionStartOf($child)->context->getOrElse(''));

        Queue::assertNotPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $reply): bool => $reply->actorId === $parent->actorId(),
        );
    }

    public function test_a_reply_to_an_older_message_keeps_the_assignment_open(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));
        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId));

        $this->openRun($child, $inboxId);

        $needle = __('agents.prompts.subagent_brief', [
            'inbox' => $inboxId,
            'number' => 2,
        ]);

        $haystack = $this->sessionStartOf($child)->context->getOrElse('');

        $this->assertStringContainsString($needle, $haystack);
    }

    public function test_the_parent_deleting_its_brief_withdraws_the_work(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->asActor($parent, fn (): mixed => $this->dispatch(new DeleteMessageCommand($inboxId, $briefId)));

        $this->openRun($child, $inboxId);

        $needle = __('agents.prompts.subagent_brief', [
            'inbox' => $inboxId,
            'number' => 1,
        ]);

        $haystack = $this->sessionStartOf($child)->context->getOrElse('');

        $this->assertStringNotContainsString($needle, $haystack);
    }

    public function test_deleting_the_parent_ends_the_work(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);
        $agentId = $agents->findMany(AgentFilters::forActors($parent->actorId()))->sole()->id;

        $this->dispatch(
            new DeleteAgentCommand(
                $agentId,
                DeleteAgentData::new(),
            ),
        );

        $this->openRun($child, $inboxId);

        $needle = __('agents.prompts.subagent_brief', [
            'inbox' => $inboxId,
            'number' => 1,
        ]);

        $haystack = $this->sessionStartOf($child)->context->getOrElse('');

        $this->assertStringNotContainsString($needle, $haystack);
    }

    public function test_a_child_of_a_deleted_parent_owes_no_answers(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);
        $triggers = $this->app->make(ReplyTriggerResolver::class);

        $this->assertTrue($triggers->isTriggeredBy($parent->actorId(), $inboxId, $child->actorId()));
        $this->assertSame([$briefId], array_column($triggers->triggersFor($child), 'id'));

        $agentId = $agents->findMany(AgentFilters::forActors($parent->actorId()))->sole()->id;

        $this->dispatch(
            new DeleteAgentCommand(
                $agentId,
                DeleteAgentData::new(),
            ),
        );

        $this->assertFalse($triggers->isTriggeredBy($parent->actorId(), $inboxId, $child->actorId()));
        $this->assertSame([], $triggers->triggersFor($child));

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the pages.'));
        $this->asActor($child, fn (): string => $this->write($inboxId, 'Done.'));

        $this->assertSame([], $triggers->triggersFor($child));

        $this->assertDatabaseMissing('actor_frames', [
            'type' => 'agents.subagent_results',
            'actor_id' => $parent->actorId(),
        ]);
    }

    /**
     * Writes the signed-in agent's answer to the message on purpose.
     */
    private function reply(string $inboxId, string $messageId): MessageContract
    {
        $data = CreateMessageData::new('Done.');

        return $this->dispatch(new CreateMessageCommand($inboxId, $data, Some::create($messageId)));
    }
}
