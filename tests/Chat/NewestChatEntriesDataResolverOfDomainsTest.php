<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\WriteChatMark\WriteChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dto\MarkWrite;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\NewestChatEntriesDataResolver;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use Illuminate\Support\Facades\Event;
use Inertia\Support\Header;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewestChatEntriesDataResolver::class)]
final class NewestChatEntriesDataResolverOfDomainsTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_a_card_of_a_record_comes_only_when_what_it_shows_changed(): void
    {
        $chatId = $this->chat();
        $data = CreateQuestionData::new('Which database?', 'It matters later.');
        $question = $this->dispatch(new CreateQuestionCommand($data));
        $record = RecordReference::to(Question::class, $question->id)->toText();
        $card = $this->markChat($chatId, CreateChatMarkData::new(ChatMarkType::Record, $record));

        $this->writeMessages($chatId, 2);

        $cursor = $this->cursorOf($chatId);

        $this->assertSame([], $this->changedIdsOf($chatId, $cursor));

        $this->dispatch(new UpdateQuestionCommand($question->id, UpdateQuestionData::new(title: 'Which queue?')));

        $newest = $this->newestOf($chatId, $cursor);

        $this->assertSame([$card->id], array_column($newest['items'], 'id'));
        $this->assertSame([], $this->changedIdsOf($chatId, $newest['changeCursor']));
    }

    public function test_a_line_that_opens_a_record_travels_by_itself_and_has_the_chat_read_no_change_of_that_record(): void
    {
        $agent = $this->newActor();
        $chatId = $this->chat($agent);
        $question = $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new('Which database?', 'It matters.')));
        $record = RecordReference::to(Question::class, $question->id);
        $origin = new RunOrigin($this->startChatRun($agent, $chatId), $agent->actorId(), InboxSubject::of($chatId));

        $write = new MarkWrite(
            $origin,
            QuestionsDomain::class,
            'questions.created',
            1,
            MarkStep::Lifecycle,
            $question->id,
            CreateChatMarkData::new(ChatMarkType::Activity, 'Asked'),
            openedRecord: new Some($record),
        );

        Event::fake([ChatStepShown::class]);

        $this->app->make(CommandBus::class)->dispatch(new WriteChatMarkCommand($agent->actorId(), $write, new Some($chatId)));

        $sent = Event::dispatched(ChatStepShown::class)->sole()[0]->broadcastWith()['entry'];

        $this->assertStringContainsString($question->id, $sent['href']);
        $this->assertSame([], $this->eventsOfRecord($chatId, $question->id));

        $this->markChat($chatId, CreateChatMarkData::new(ChatMarkType::Record, $record->toText()));

        $this->assertNotSame([], $this->eventsOfRecord($chatId, $question->id));
    }

    /**
     * The events about the record after which the page reads its newest entries again.
     *
     * @param  string  $chatId
     * @param  string  $recordId
     * @return list<string>
     */
    private function eventsOfRecord(string $chatId, string $recordId): array
    {
        $listeners = $this->get(route('chats.show', $chatId))->viewData('page')['liveProps']['newestEntries']['listeners'];
        $events = array_merge(...array_column($listeners, 'events'));

        return array_values(array_filter($events, static fn (string $event): bool => str_contains($event, $recordId)));
    }

    /**
     * A chat of the viewer and the others, by its id.
     */
    private function chat(Actor ...$others): string
    {
        $viewer = $this->current()->acting()->getOrCall($this->actor(...));

        return $this->openInbox('Talk', [$viewer, ...$others])->id;
    }

    /**
     * Writes the messages, the first first, and gives them back.
     *
     * @param  string  $chatId
     * @param  int  $count
     * @return list<MessageHeader>
     */
    private function writeMessages(string $chatId, int $count): array
    {
        $inboxes = $this->domain(InboxesApi::class);

        return array_map(
            static fn (int $number): MessageHeader => $inboxes->send($chatId, "Message {$number}"),
            range(1, $count),
        );
    }

    /**
     * Puts the mark in the chat.
     */
    private function markChat(string $chatId, CreateChatMarkData $data): ChatMarkResource
    {
        return $this->dispatch(new CreateChatMarkCommand($chatId, $data));
    }

    /**
     * The cursor a page holds that read the newest entries a while after they were written.
     */
    private function cursorOf(string $chatId): string
    {
        $this->travel(1)->minutes();

        return $this->newestOf($chatId)['changeCursor'];
    }

    /**
     * The ids of the entries a read with the cursor brings.
     *
     * @param  string  $chatId
     * @param  string  $cursor
     * @return list<string>
     */
    private function changedIdsOf(string $chatId, string $cursor): array
    {
        return array_column($this->newestOf($chatId, $cursor)['items'], 'id');
    }

    /**
     * What a live read of the newest entries of the chat's page brings, sent with the cursor or without one.
     *
     * @param  string  $chatId
     * @param  string|null  $cursor
     * @return array<string, mixed>
     */
    private function newestOf(string $chatId, string|null $cursor = null): array
    {
        $address = route('chats.show', $chatId);
        $page = $this->get($address)->viewData('page');

        $headers = [
            Header::VERSION => $page['version'],
            Header::PARTIAL_COMPONENT => $page['component'],
            Header::PARTIAL_ONLY => 'newestEntries',
            ChatRequest::CHANGE_CURSOR_HEADER => $cursor,
        ];

        return $this->get($address, array_filter($headers))->viewData('page')['props']['newestEntries'];
    }
}
