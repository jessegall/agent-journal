<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Models\Question;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatEntriesDataResolver::class)]
final class ChatEntriesDataResolverOfDomainsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * Leaves out the search for the records each message names, which runs in the queue and shows on no page here.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([MentionLinker::class]);
    }

    public function test_a_shared_card_that_is_gone_leaves_no_line_for_a_user_who_reads_along_with_agents(): void
    {
        $user = $this->actor();
        $inboxId = $this->chatWith($this->agentActor());

        $question = $this->dispatch(
            new CreateQuestionCommand(CreateQuestionData::new('Which database?', 'It matters later.')),
        );

        $toText = RecordReference::to(Question::class, $question->id)->toText();

        $data = CreateChatMarkData::new(
            ChatMarkType::Record,
            $toText,
        );

        $this->dispatch(new CreateChatMarkCommand($inboxId, $data));

        $this->assertCount(1, $this->entriesOf($inboxId)['items']);

        $this->asActor($user, fn () => $this->dispatch(new DeleteQuestionCommand($question->id)));

        $this->assertSame([], $this->entriesOf($inboxId)['items']);
    }

    public function test_a_message_of_the_journal_shows_the_journal_and_opens_what_made_it(): void
    {
        $chatId = $this->chatWith($this->actor());
        $question = $this->dispatch(
            new CreateQuestionCommand(CreateQuestionData::new('Which database?', 'It matters later.')),
        );

        $this->current()->actingAsJournal(function () use ($chatId, $question): void {
            $message = $this->writeMessages($chatId, 1);
            $source = RecordReference::to(Message::class, $message->id)->toText();
            $subject = RecordReference::to(Question::class, $question->id)->toText();

            $this->dispatch(new CreateLinkCommand($source, $subject));
        });

        $entry = $this->entriesOf($chatId)['items'][0];

        $this->assertSame(__('chat.author.journal_name'), $entry['author']['name']);
        $this->assertFalse($entry['author']['isPerson']);
        $this->assertSame(['Which database?'], array_column($entry['records'], 'title'));
    }

    /**
     * A chat of the actors, by its id.
     */
    private function chatWith(Actor ...$actors): string
    {
        return $this->openInbox('Talk', array_values($actors))->id;
    }

    /**
     * Writes messages with a number behind the word, and gives back the last.
     */
    private function writeMessages(string $chatId, int $count, string $word = 'Message'): MessageHeader
    {
        $inboxes = $this->domain(InboxesApi::class);

        foreach (self::messageTexts($count, $word) as $text) {
            $message = $inboxes->send($chatId, $text);
        }

        return $message;
    }

    /**
     * The texts writeMessages and writeHistory write.
     *
     * @param  int  $count
     * @param  string  $word
     * @return list<string>
     */
    private static function messageTexts(int $count, string $word = 'Message'): array
    {
        return array_map(static fn (int $number): string => "{$word} {$number}", range(1, $count));
    }

    /**
     * The entries the chat's page sends for the cursor or around the message.
     *
     * @param  string  $chatId
     * @param  string|null  $cursor
     * @param  string|null  $message
     * @return array<string, mixed>
     */
    private function entriesOf(string $chatId, string|null $cursor = null, string|null $message = null): array
    {
        $address = route('chats.show', [
            'inbox' => $chatId,
            ChatEntryListData::PAGE_NAME => $cursor,
            'message' => $message,
        ]);

        return $this->get($address)->inertiaProps('entries');
    }
}
