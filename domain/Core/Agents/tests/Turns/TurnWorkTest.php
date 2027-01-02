<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Turns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\TurnWork;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnWork::class)]
final class TurnWorkTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $agent;

    private string $chatId = '';

    private string $betweenId = '';

    private string $messageId = '';

    /**
     * An agent whose last turn in a chat counted for another one too, and a message of an agent that works in a third.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $asker = $this->agentActor();
        $this->agent = $this->agentActor();

        $inboxes = $this->domain(InboxesApi::class);
        $asking = $this->openInbox('Asking', [$user, $asker]);

        $this->chatId = $this->openInbox('Work', [$user, $this->agent])->id;
        $this->betweenId = $this->openInbox('Between', [$asker, $this->agent])->id;

        $this->workInRun($asker, $asking->id);

        $this->messageId = $this->asActor($asker, fn (): string => $inboxes->send($this->betweenId, 'Help me.')->id);

        foreach ([$this->chatId, $this->betweenId] as $inboxId) {
            $run = $this->workInRun($this->agent, $inboxId);

            $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));
        }
    }

    public function test_a_turn_for_a_message_starts_with_what_its_writer_worked_for_and_without_the_turn_before(): void
    {
        $added = $this->added($this->betweenId, [$this->messageId]);

        $this->assertCount(2, $added);
        $this->assertSame(InboxSubject::of($this->betweenId), $added[0]);
        $this->assertNotContains('another chat', $added);
    }

    public function test_a_turn_without_a_message_and_one_that_was_cut_off_go_on_with_the_turn_before(): void
    {
        $this->assertSame(['another chat'], $this->added($this->chatId, []));

        $cutOff = $this->added($this->betweenId, [$this->messageId], goesOn: true);

        $this->assertContains('another chat', $cutOff);
        $this->assertCount(3, $cutOff);
    }

    /**
     * What a turn of the agent in the inbox counts for beside it.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  bool  $goesOn
     * @return list<string>
     */
    private function added(string $inboxId, array $messageIds, bool $goesOn = false): array
    {
        return $this->app->make(TurnWork::class)->addedFor($this->agent->actorId(), $inboxId, $messageIds, $goesOn);
    }
}
