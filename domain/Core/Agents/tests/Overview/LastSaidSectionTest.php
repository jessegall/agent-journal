<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\AgentSessionReader;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Overview\LastSaidSection;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(LastSaidSection::class)]
final class LastSaidSectionTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_the_newest_five_messages_of_others_stand_oldest_first_and_none_of_its_own(): void
    {
        [$agent, $user, $inboxId] = $this->chat();

        foreach (range(1, 7) as $number) {
            $this->travel(1)->seconds();
            $this->readBy($agent, $inboxId, $this->said($user, $inboxId, "Word {$number}."));
        }

        $this->said($agent, $inboxId, 'My own news.');

        $text = $this->textFor($agent, $inboxId);

        $this->assertStringNotContainsString('Word 2.', $text);
        $this->assertStringNotContainsString('My own news.', $text);
        $this->assertSame(5, substr_count($text, '- Message '));
        $this->assertMatchesRegularExpression('/Word 3\..*Word 4\..*Word 5\..*Word 6\..*Word 7\./s', $text);
        $this->assertStringContainsString($user->name(), $text);
        $this->assertSame(5, substr_count($text, __('agents.overview.last_said_no_reply')));
    }

    public function test_an_old_message_and_one_not_read_yet_are_left_out_and_nothing_to_show_is_no_section(): void
    {
        [$agent, $user, $inboxId] = $this->chat();

        $this->assertSame([], $this->linesFor($agent, $inboxId));

        $this->travel(-5)->hours();
        $this->readBy($agent, $inboxId, $this->said($user, $inboxId, 'Long ago.'));
        $this->travelBack();
        $this->said($user, $inboxId, 'Still unread.');

        $this->assertSame([], $this->linesFor($agent, $inboxId));
    }

    public function test_each_message_holds_the_replies_to_it_and_of_more_than_two_the_newest_two(): void
    {
        [$agent, $user, $inboxId] = $this->chat();

        $asked = $this->said($user, $inboxId, 'Paint the fence.');
        $this->travel(1)->seconds();
        $other = $this->said($user, $inboxId, 'Close the gate.');

        $this->readBy($agent, $inboxId, $asked, $other);

        foreach (['First coat.', 'Second coat.', 'Third coat.'] as $words) {
            $this->travel(1)->seconds();
            $this->said($agent, $inboxId, $words, new Some($asked->id));
        }

        $text = $this->textFor($agent, $inboxId);

        $this->assertStringNotContainsString('First coat.', $text);
        $this->assertMatchesRegularExpression('/Second coat\..*Third coat\..*Close the gate\./s', $text);
        $this->assertStringContainsString(__('agents.overview.last_said_replies', ['count' => 3, 'shown' => 2]), $text);
        $this->assertStringEndsWith(__('agents.overview.last_said_no_reply'), $text);
    }

    public function test_a_long_message_and_a_long_reply_show_their_first_thousand_characters(): void
    {
        [$agent, $user, $inboxId] = $this->chat();

        $asked = $this->said($user, $inboxId, str_repeat('a', 1_000).'TAIL');

        $this->readBy($agent, $inboxId, $asked);
        $this->said($agent, $inboxId, str_repeat('b', 1_000).'END', new Some($asked->id));

        $text = $this->textFor($agent, $inboxId);

        $this->assertStringContainsString(str_repeat('a', 1_000), $text);
        $this->assertStringNotContainsString('TAIL', $text);
        $this->assertStringNotContainsString('END', $text);
        $this->assertSame(2, substr_count($text, __('agents.overview.last_said_cut', ['count' => '1,000'])));
    }

    public function test_a_child_reads_what_its_parent_said_to_it(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->readBy($child, $inboxId, $this->said($parent, $inboxId, 'Start with the gate.'));

        $text = $this->textFor($child, $inboxId);

        $this->assertStringContainsString('Start with the gate.', $text);
        $this->assertStringContainsString($parent->name(), $text);
    }

    public function test_an_agent_back_from_another_driver_reads_what_it_missed_in_place_of_this(): void
    {
        [$agent, $user, $inboxId] = $this->chat();

        $this->readBy($agent, $inboxId, $this->said($user, $inboxId, 'Go on.'));

        $sessions = $this->createStub(AgentSessionReader::class);
        $sessions->method('isBackFromAnother')->willReturn(true);
        $sessions->method('lastTurnOn')->willReturn(None::create());
        $this->app->instance(AgentSessionReader::class, $sessions);

        $this->assertSame([], $this->linesFor($agent, $inboxId));
    }

    public function test_five_messages_with_replies_take_as_many_reads_of_messages_as_one(): void
    {
        [$agent, $user, $inboxId] = $this->chat();

        $this->answeredMessage($agent, $user, $inboxId);
        $one = $this->queriesOn('messages', fn () => $this->linesFor($agent, $inboxId));

        foreach (range(1, 4) as $number) {
            $this->answeredMessage($agent, $user, $inboxId);
        }

        $five = $this->queriesOn('messages', fn () => $this->linesFor($agent, $inboxId));

        $this->assertCount(2, $one);
        $this->assertCount(2, $five);
    }

    /**
     * An agent and a user in a chat: the two and the chat's id.
     *
     * @return array{Actor, Actor, string}
     */
    private function chat(): array
    {
        $agent = $this->agentActor();
        $user = $this->actor();

        return [$agent, $user, $this->openInbox('Talk', [$user, $agent])->id];
    }

    /**
     * A message the writer sends in the chat.
     *
     * @param  Actor  $writer
     * @param  string  $inboxId
     * @param  string  $words
     * @param  Option<string>  $repliesToMessageId
     * @return MessageHeader
     */
    private function said(
        Actor $writer,
        string $inboxId,
        string $words,
        Option $repliesToMessageId = new None(),
    ): MessageHeader {
        $inboxes = $this->domain(InboxesApi::class);

        return $this->asActor($writer, static fn () => $inboxes->send($inboxId, $words, $repliesToMessageId));
    }

    /**
     * Records the reader as having read the messages.
     */
    private function readBy(Actor $reader, string $inboxId, MessageHeader ...$messages): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $versions = array_column($messages, 'version', 'id');

        $this->asActor($reader, static fn () => $inboxes->read([$inboxId], $versions));
    }

    /**
     * A message of the user that the agent read and replied to.
     */
    private function answeredMessage(Actor $agent, Actor $user, string $inboxId): void
    {
        $asked = $this->said($user, $inboxId, 'Look.');

        $this->readBy($agent, $inboxId, $asked);
        $this->said($agent, $inboxId, 'Seen.', new Some($asked->id));
    }

    /**
     * The lines the agent reads while it works in the chat.
     *
     * @return list<string>
     */
    private function linesFor(Actor $agent, string $inboxId): array
    {
        $current = $this->createStub(CurrentInbox::class);
        $current->method('id')->willReturn(new Some($inboxId));
        $this->app->instance(CurrentInbox::class, $current);

        return $this->app->make(LastSaidSection::class)->linesFor($agent);
    }

    /**
     * Those lines as one text.
     */
    private function textFor(Actor $agent, string $inboxId): string
    {
        return implode("\n", $this->linesFor($agent, $inboxId));
    }
}
