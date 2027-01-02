<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Entries;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\MarkedMessageReader;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkedMessageReader::class)]
final class MarkedMessageReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $user;

    private Actor $agent;

    private string $chatId;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);

        $this->user = $this->actor();

        $this->agent = $this->agentActor();
        $this->chatId = $this->openInbox('Talk', [$this->user, $this->agent])->id;
    }

    public function test_each_mark_reads_its_own_message(): void
    {
        $this->write($this->openAgentInbox(), 'One', 'Two', 'Three');

        $read = array_values($this->app->make(MarkedMessageReader::class)->messagesOf($this->marks()));

        $this->assertSame(
            ['One', 'Two', 'Three'],
            array_map(static fn ($marked): string => $marked->message->body, $read),
        );
        $this->assertCount(2, $read[0]->memberIds);
    }

    public function test_the_number_of_queries_stays_the_same_however_many_marks_there_are(): void
    {
        $inboxId = $this->openAgentInbox();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->findMany(InboxFilters::all()->only($this->chatId))->sole();

        $this->fillInbox($inboxId, $this->agent, 60);
        $messages = $inboxes->findMessages(MessageFilters::inInbox($inboxId), new MessageHeaders());

        $this->seedAsCommand(function () use ($chat, $messages): void {
            foreach ($messages->take(6) as $message) {
                ChatMark::createMessageBox($this->agent, $chat, $message);
            }
        });

        $few = $this->tablesAskedToList();

        $this->seedAsCommand(function () use ($chat, $messages): void {
            foreach ($messages->skip(6) as $message) {
                ChatMark::createMessageBox($this->agent, $chat, $message);
            }
        });

        $this->assertCount(60, $this->marks());
        $this->assertSame($few, $this->tablesAskedToList());
    }

    /**
     * The tables asked to list the newest entries of the chat, with nothing remembered from before.
     *
     * @return list<string>
     */
    private function tablesAskedToList(): array
    {
        $this->app->forgetScopedInstances();

        $chat = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only([$this->chatId]))
            ->sole();
        $pager = $this->app->make(ChatEntryPager::class);
        $page = $this->asActor($this->user, static fn () => $pager->newest($chat));
        $entries = $this->app->make(ChatEntryReader::class);

        return $this->tablesAskedBy(fn () => $this->asActor($this->user, static fn () => $entries->listOf($chat, $page)));
    }

    /**
     * An inbox of the agent with another one.
     */
    private function openAgentInbox(): string
    {
        return $this->openInbox('Between agents', [$this->agent, $this->agentActor()])->id;
    }

    /**
     * Has the agent send the messages.
     */
    private function write(string $inboxId, string ...$messages): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        foreach ($messages as $message) {
            $this->travel(1)->seconds();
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
