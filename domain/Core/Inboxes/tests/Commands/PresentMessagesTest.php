<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\PresentMessages\PresentMessagesCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PhpOption\None;

#[CommandTest(PresentMessagesCommand::class)]
final class PresentMessagesTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * The run the agent was shown the messages in.
     */
    private const string RUN = '01J0000000000000000000RUN0';

    /**
     * The turn the agent was shown the messages in.
     */
    private const string TURN = '01J000000000000000000TURN0';

    /**
     * A message that no longer exists.
     */
    private const string GONE = '01J000000000000000000GONE0';

    public function test_the_messages_shown_in_a_turn_are_read_and_remember_that_turn(): void
    {
        $asker = $this->actor();
        $agent = $this->newActor();
        $inbox = $this->inboxWith($asker, $agent);
        $question = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => 'Why?']), None::create()));
        $origin = new RunOrigin(self::RUN, $agent->getKey(), 'inbox:'.$inbox->id);

        $shown = $this->asActor($agent, fn () => $this->dispatch(
            new PresentMessagesCommand($inbox->id, [$question->id, self::GONE], $origin, self::TURN),
        ));

        $this->assertSame([$question->id], array_column($shown, 'id'));

        $this->assertDatabaseHas('message_receipts', [
            'message_id' => $question->id,
            'actor_id' => $agent->getKey(),
            'last_run_id' => $origin->runId,
            'last_turn_id' => self::TURN,
        ]);

        $this->assertDatabaseHas('message_readers', ['message_id' => $question->id, 'actor_id' => $agent->getKey()]);
    }

    public function test_messages_are_never_recorded_as_shown_to_another_actor_than_the_run_s_own(): void
    {
        $asker = $this->actor();
        $inbox = $this->inboxWith($asker);
        $question = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => 'Why?']), None::create()));
        $origin = new RunOrigin(self::RUN, 'someone-else', 'inbox:'.$inbox->id);

        $this->expectException(InboxRefused::class);

        $this->dispatch(new PresentMessagesCommand($inbox->id, [$question->id], $origin, self::TURN));
    }
}
