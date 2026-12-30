<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Some;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Support\Waits\MessageWaitSource;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageWaitSource::class)]
final class MessageWaitSourceTest extends EngineTestCase
{
    use SeedsAskedMessages;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);

        $this->seedChat();
    }

    public function test_a_task_waits_for_the_message_and_names_it(): void
    {
        $this->blockOn($this->messageOf($this->writer));

        $this->assertSame(TaskStatus::Blocked, $this->blockedTask()->status);
        $this->assertCount(1, $this->blockedTask()->waits);
    }

    public function test_a_message_that_asks_for_no_answer_is_refused(): void
    {
        $this->assertRefused('task.message_asks_nothing', $this->messageOf($this->writer, requestsAnswer: false));
    }

    public function test_a_message_of_another_is_refused(): void
    {
        $this->assertRefused('task.strange_message', $this->messageOf($this->other));
    }

    public function test_an_answered_message_is_refused(): void
    {
        $asked = $this->messageOf($this->writer);

        $this->messageOf($this->other, repliesTo: new Some($asked));

        $this->assertRefused('task.already_over', $asked);
    }

    /**
     * Blocks the task on the message and expects the refusal.
     */
    private function assertRefused(string $refusal, string $messageId): void
    {
        try {
            $this->blockOn($messageId);

            $this->fail('It was not refused.');
        } catch (DomainRefusal $refused) {
            $this->assertSame($refusal, $refused->refusal);
        }
    }
}
