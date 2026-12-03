<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Illuminate\Support\Str;
use Tests\Support\Bus\RecordedCommand;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner reads an agent's message the chat showed, with the payload the page records.
 */
#[TestsRoute('POST', 'chat.read')]
final class ReadPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_refusing_a_message_reads_it_as_the_chat_does(): void
    {
        $messageId = $this->questionOfAda($this->journal);

        $this->assertReachedAndDispatchesItsCommands($this->readOf(RouteCall::recorded('chat-refuse', [
            '01JPAGEREQUESTINBOX0000000' => Message::query()->findOrFail($messageId)->inbox_id,
            '01JPAGEREQUESTMESSAGE00000' => $messageId,
        ]), $messageId));
    }

    public function test_two_messages_read_at_once_each_run_under_a_key_of_their_own(): void
    {
        [$first, $second] = $this->questionsOfAda($this->journal, ['Which port?', 'Which host?']);

        $call = RouteCall::recorded('chat-read', [
            '01JPAGEREQUESTINBOX0000000' => Message::query()->findOrFail($first)->inbox_id,
            '01JPAGEREQUESTMESSAGE00000' => $first,
        ])->headers(['Idempotency-Key' => strtolower((string) Str::ulid())]);

        $call->payload([...$call->payload, 'messageIds' => [$first, $second]]);

        $this->assertReachedAndDispatchesItsCommands($this->readOf($this->readOf($call, $first), $second));

        $keys = array_map(fn (RecordedCommand $read) => $read->requestKey, $this->journal->dispatched());
        $this->assertCount(2, array_unique(array_filter($keys)));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $messageId = $this->questionOfAda($journal);

        return $this->readOf(RouteCall::recorded('chat-read', [
            '01JPAGEREQUESTINBOX0000000' => Message::query()->findOrFail($messageId)->inbox_id,
            '01JPAGEREQUESTMESSAGE00000' => $messageId,
        ]), $messageId);
    }

    /**
     * Ada asks the owner in their pair chat, and the owner acts again; the message's id.
     */
    private function questionOfAda(TestJournal $journal): string
    {
        return $this->questionsOfAda($journal, ['Which port?'])[0];
    }

    /**
     * Ada asks the owner each question in their pair chat, and the owner acts again; the messages' ids in order.
     *
     * @param  list<string>  $questions
     * @return list<string>
     */
    private function questionsOfAda(TestJournal $journal, array $questions): array
    {
        $start = $journal->owner()->signedStart('Ada');
        $inbox = $journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Ada')->pairChatOf('Owner', 'Ada');
        $ada = $journal->actAsAgentIds($start->agent->id, $start->session->id);

        $messageIds = array_map(
            fn (string $question) => $ada->run(new SendMessageCommand($inbox->id, $question)),
            $questions,
        );

        $journal->actAs('Owner');

        return $messageIds;
    }

    /**
     * The recorded call reads the message.
     */
    private function readOf(RouteCall $call, string $messageId): RouteCall
    {
        $message = Message::query()->findOrFail($messageId);

        return $call
            ->reply(ReadMessageCommand::class, ShownMessage::of($message))
            ->expects(ReadMessageCommand::class, ['messageId' => $messageId]);
    }
}
