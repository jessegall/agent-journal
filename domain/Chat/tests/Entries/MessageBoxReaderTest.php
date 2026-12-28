<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Entries;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Entries\MessageBoxReader;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageBoxReader::class)]
final class MessageBoxReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $agent;

    private string $chatId;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();

        $this->agent = $this->agentActor();
        $this->chatId = $this->openInbox('Talk', [$user, $this->agent])->id;
    }

    public function test_a_box_holds_the_messages_from_its_first_until_the_next_box_of_the_same_agents(): void
    {
        $firstId = $this->openAgentInbox();
        $otherId = $this->openAgentInbox();

        $this->box($firstId, 'One', 'Two', 'Three');
        $this->box($otherId, 'Alone');
        $this->box($firstId, 'Four');

        $boxes = array_values($this->app->make(MessageBoxReader::class)->boxesOf($this->marks()));

        $this->assertSame(['Three', 'Alone', 'Four'], array_map(static fn ($box): string => $box->newest->body, $boxes));
        $this->assertSame([3, 1, 1], array_column($boxes, 'count'));
        $this->assertSame([false, true, true], array_column($boxes, 'isLast'));

        $previous = array_map(
            static fn ($box): string => $box->previous->map(static fn (MessageContract $message) => $message->body)
                ->getOrElse('none'),
            $boxes,
        );

        $this->assertSame(['Two', 'none', 'Three'], $previous);
    }

    public function test_the_number_of_queries_stays_the_same_however_many_boxes_there_are(): void
    {
        $this->box($this->openAgentInbox(), 'One', 'Two');

        $reader = $this->app->make(MessageBoxReader::class);
        $one = $this->marks();
        $forOne = $this->tablesAskedBy(static fn () => $reader->boxesOf($one));

        $this->box($this->openAgentInbox(), 'One', 'Two');
        $this->box($this->openAgentInbox(), 'One', 'Two', 'Three');

        $three = $this->marks();
        $forThree = $this->tablesAskedBy(static fn () => $reader->boxesOf($three));

        $this->assertCount(3, $three);
        $this->assertSame($forOne, $forThree);
    }

    /**
     * An inbox of the agent with another one.
     */
    private function openAgentInbox(): string
    {
        return $this->openInbox('Between agents', [$this->agent, $this->agentActor()])->id;
    }

    /**
     * Has the agent send the messages after the user wrote in the chat, so they stand there in a box of their own.
     */
    private function box(string $inboxId, string ...$messages): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($this->chatId, 'Go on.');

        foreach ($messages as $message) {
            $this->asActor($this->agent, static fn () => $inboxes->send($inboxId, $message));
        }
    }

    /**
     * The marks of the chat, the oldest first.
     *
     * @return Collection<int, ChatMark>
     */
    private function marks(): Collection
    {
        return ChatMark::query()->inInbox($this->chatId)->messageBoxes()->orderBy('id')->get()->toBase();
    }
}
