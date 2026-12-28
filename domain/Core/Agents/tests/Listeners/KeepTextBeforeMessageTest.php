<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sessions\Contracts\RunTextLog;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Listeners\KeepTextBeforeMessage;
use Domain\Core\Agents\Tests\Support\ShowsTurnTexts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepTextBeforeMessage::class)]
final class KeepTextBeforeMessageTest extends EngineTestCase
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

    public function test_what_the_agent_wrote_before_someone_elses_message_stays_when_it_answers_with_a_tool(): void
    {
        $this->show('story', 0, 'Once upon a time.');
        $this->sendAs($this->actor()->actorId(), 'And a dragon, please.');
        $this->show('answer', 0, 'I add one.');

        $this->texts()->noteReply($this->origin(), []);

        $this->assertSame(['Once upon a time.'], $this->texts()->textsOf($this->origin()));
    }

    public function test_a_message_of_the_agent_itself_keeps_nothing_before_it(): void
    {
        $this->show('story', 0, 'Once upon a time.');
        $this->sendAs($this->origin()->actorId, 'Here is your story.');

        $this->texts()->noteReply($this->origin(), []);

        $this->assertSame([], $this->texts()->textsOf($this->origin()));
    }

    /**
     * Writes a message in the chat of the run.
     */
    private function sendAs(string $actorId, string $words): void
    {
        $inboxId = InboxSubject::inboxIdOf($this->origin()->subject)->get();
        $writer = $this->domain(ActorResolver::class)->actorOf($actorId);

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($inboxId, $words));
    }

    /**
     * Where the texts of the run are kept.
     */
    private function texts(): RunTextLog
    {
        return $this->app->make(RunTextLog::class);
    }
}
