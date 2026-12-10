<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Deprecated\Support\IdList;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner reads the agent's messages the chat showed, with the payload the page records, as one action.
 */
#[TestsRoute('POST', 'chat.read')]
final class ReadShownControllerReadPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_refusing_a_message_reads_it_as_the_chat_does(): void
    {
        $messageId = $this->questionOfAda($this->journal);

        $recorded = RouteCall::recorded('chat-refuse', [
            '01JPAGEREQUESTINBOX0000000' => Message::query()->findOrFail($messageId)->inbox_id,
            '01JPAGEREQUESTMESSAGE00000' => $messageId,
        ]);
        $read = $this->readOf($recorded, [$messageId]);
        $this->assertReachedAndDispatchesItsCommands($read);
    }

    public function test_two_messages_shown_at_once_are_read_in_one_action(): void
    {
        [$first, $second] = $this->questionsOfAda($this->journal, ['Which port?', 'Which host?']);

        $call = RouteCall::recorded('chat-read', [
            '01JPAGEREQUESTINBOX0000000' => Message::query()->findOrFail($first)->inbox_id,
            '01JPAGEREQUESTMESSAGE00000' => $first,
        ])->headers(['Idempotency-Key' => strtolower((string) Str::ulid())]);

        $call->payload([...$call->payload, 'messageIds' => [$first, $second]]);

        $this->assertReachedAndDispatchesItsCommands($this->readOf($call, [$first, $second]));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $messageId = $this->questionOfAda($journal);

        $recorded = RouteCall::recorded('chat-read', [
            '01JPAGEREQUESTINBOX0000000' => Message::query()->findOrFail($messageId)->inbox_id,
            '01JPAGEREQUESTMESSAGE00000' => $messageId,
        ]);

        return $this->readOf($recorded, [$messageId]);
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
        $inbox = $journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Ada')->pairChatOf('Owner', 'Ada');
        $ada = $journal->actAsAgentIds($start->agent->id, $start->session->id);

        $messageIds = array_map(
            fn (string $question) => $ada->run(new SendMessageCommand($inbox->id, $question))->get()->id,
            $questions,
        );

        $journal->actAs('Owner');

        return $messageIds;
    }

    /**
     * The recorded call reads the messages.
     *
     * @param  string|list<string>  ...$messageIds
     */
    private function readOf(RouteCall $call, array|string ...$messageIds): RouteCall
    {
        $flatMessageIds = IdList::flatten($messageIds);

        return $call
            ->reply(ReadShownMessagesCommand::class, null)
            ->expects(ReadShownMessagesCommand::class, ['messageIds' => $flatMessageIds]);
    }
}
