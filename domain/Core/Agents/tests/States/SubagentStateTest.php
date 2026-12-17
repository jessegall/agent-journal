<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\SubagentState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Support\Facades\Queue;
use Override;
use PhpOption\Some;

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
        $brief = __('agents.states.subagent.brief', ['inbox' => $inboxId, 'number' => 1]);

        $this->openRun($child, InboxSubject::of($inboxId));

        $this->assertStringContainsString($brief, $this->sessionStartOf($child)->context);
    }

    public function test_a_turn_about_another_subject_gets_no_brief(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();
        $brief = __('agents.states.subagent.brief', ['inbox' => $inboxId, 'number' => 1]);

        $this->openRun($child, 'task:8');

        $this->assertStringNotContainsString($brief, $this->sessionStartOf($child)->context);
    }

    public function test_an_answer_to_the_newest_message_ends_the_assignment_and_starts_no_turn_of_the_parent(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $followUpId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));
        $followUp = __('agents.states.subagent.brief', ['inbox' => $inboxId, 'number' => 2]);

        $this->openRun($child, InboxSubject::of($inboxId));

        $this->assertStringContainsString($followUp, $this->sessionStartOf($child)->context);

        $this->asActor($child, fn (): MessageResource => $this->answer($inboxId, $followUpId));

        $this->assertStringNotContainsString($followUp, $this->sessionStartOf($child)->context);
        Queue::assertNotPushed(ReplyToMessage::class, static fn (ReplyToMessage $reply): bool => $reply->actorId === $parent->getKey());
    }

    public function test_an_answer_to_an_older_message_keeps_the_assignment_open(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));
        $this->asActor($child, fn (): MessageResource => $this->answer($inboxId, $briefId));

        $this->openRun($child, InboxSubject::of($inboxId));

        $this->assertStringContainsString(__('agents.states.subagent.brief', [
            'inbox' => $inboxId,
            'number' => 2,
        ]), $this->sessionStartOf($child)->context);
    }

    public function test_the_parent_deleting_its_brief_withdraws_the_work(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->asActor($parent, fn (): mixed => $this->dispatch(new DeleteMessageCommand($inboxId, $briefId)));

        $this->openRun($child, InboxSubject::of($inboxId));

        $this->assertStringNotContainsString(__('agents.states.subagent.brief', [
            'inbox' => $inboxId,
            'number' => 1,
        ]), $this->sessionStartOf($child)->context);
    }

    public function test_deleting_the_parent_ends_the_work(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);

        $agents->delete($agents->forActor($parent)->get()->id);

        $this->openRun($child, InboxSubject::of($inboxId));

        $this->assertStringNotContainsString(__('agents.states.subagent.brief', [
            'inbox' => $inboxId,
            'number' => 1,
        ]), $this->sessionStartOf($child)->context);
    }

    /**
     * Writes the signed-in agent's answer to the message on purpose.
     */
    private function answer(string $inboxId, string $messageId): MessageResource
    {
        $data = CreateMessageData::from(['body' => 'Done.']);

        return $this->dispatch(new CreateMessageCommand($inboxId, $data, Some::create($messageId)));
    }
}
