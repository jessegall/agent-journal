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

    private const string INBOX_ID = '7';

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

        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringContainsString(self::ANSWER, $this->toolRequestOf($parent)->context->getOrElse(''));
        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context->getOrElse(''));
        $this->assertDatabaseHas('message_readers', ['message_id' => $answerId, 'actor_id' => $parent->getKey()]);
    }

    public function test_a_turn_about_another_subject_quotes_nothing_and_the_answer_waits(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, self::ANSWER));
        $this->openRun($parent, '8');

        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_an_answer_the_parent_read_itself_is_not_quoted(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $answerId = $this->asActor($child, fn (): string => $this->write($inboxId, self::ANSWER));

        $this->asActor($parent, fn () => $this->domain(InboxesApi::class)->read($inboxId, [$answerId]));
        $this->openRun($parent, self::INBOX_ID);

        $this->assertStringNotContainsString(self::ANSWER, $this->toolRequestOf($parent)->context->getOrElse(''));
    }

    public function test_26_answers_come_as_the_oldest_25_in_order_and_then_the_last(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        foreach (range(1, 26) as $number) {
            $this->asActor($child, fn (): string => $this->write($inboxId, "Answer {$number}."));
        }

        $this->openRun($parent, '7');

        $first = $this->toolRequestOf($parent)->context->getOrElse('');
        $second = $this->toolRequestOf($parent)->context->getOrElse('');

        $this->assertLessThan(strpos($first, 'Answer 25.'), strpos($first, 'Answer 1.'));
        $this->assertStringNotContainsString('Answer 26.', $first);
        $this->assertStringContainsString('Answer 26.', $second);
        $this->assertStringNotContainsString('Answer 25.', $second);
    }
}
