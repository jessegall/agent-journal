<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Listeners\WithdrawRepeatedText;
use Domain\Core\Agents\Tests\Support\ShowsTurnTexts;
use Domain\Core\Inboxes\Events\MessageRepeated;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawRepeatedText::class)]
final class WithdrawRepeatedTextTest extends EngineTestCase
{
    use ShowsTurnTexts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->startTurn();
    }

    public function test_the_run_of_the_writer_shows_its_text_no_longer(): void
    {
        $origin = $this->origin();
        $inboxId = InboxSubject::inboxIdOf($origin->subject)->get();
        $texts = $this->createMock(RunTextLog::class);

        $texts->expects($this->once())
            ->method('withdraw')
            ->with($this->callback(static fn (RunOrigin $run): bool => $run->runId === $origin->runId));

        $this->app->instance(RunTextLog::class, $texts);

        $this->app->make(WithdrawRepeatedText::class)->handle(
            new MessageRepeated($inboxId, 'standing', $origin->actorId),
        );
    }
}
