<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\SubagentResultState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Override;

#[StateTest(SubagentResultState::class)]
final class SubagentResultStateTest extends EngineTestCase
{
    use SeedsAssignments;

    private const string SUBJECT = 'task:7';

    private const string ANSWER = 'The routes are fine.';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_the_answer_is_quoted_once_in_a_turn_about_the_subject_and_marked_read(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $answerId = $this->asActor($child, fn (): string => $this->write($inboxId, self::ANSWER));

        $this->openRun($parent, self::SUBJECT);

        $this->assertStringContainsString(self::ANSWER, $this->toolRequestOf($parent)->context);
        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context);
        $this->assertDatabaseHas('message_readers', ['message_id' => $answerId, 'actor_id' => $parent->getKey()]);
    }

    public function test_a_turn_about_another_subject_quotes_nothing_and_the_answer_waits(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, self::ANSWER));
        $this->openRun($parent, 'task:8');

        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context);
    }

    public function test_an_answer_the_parent_read_itself_is_not_quoted(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $answerId = $this->asActor($child, fn (): string => $this->write($inboxId, self::ANSWER));

        $this->asActor($parent, fn () => $this->domain(InboxesApi::class)->read($inboxId, [$answerId]));
        $this->openRun($parent, self::SUBJECT);

        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context);
    }
}
