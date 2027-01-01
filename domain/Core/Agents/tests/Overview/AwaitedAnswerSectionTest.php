<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Overview\AwaitedAnswerSection;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AwaitedAnswerSection::class)]
final class AwaitedAnswerSectionTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsOutsiders;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_only_what_it_asked_and_got_no_reply_to_stands_there_however_old_and_to_whom(): void
    {
        [$agent, $user, $inboxId] = $this->chat();

        $this->assertSame([], $this->linesFor($agent));

        $this->travel(-60)->days();
        $this->asked($agent, $inboxId, 'Which fence?');
        $this->travelBack();

        $answered = $this->asked($agent, $inboxId, 'Which gate?');
        $this->sent($user, $inboxId, 'The left one.', repliesToMessageId: new Some($answered->id));
        $this->sent($agent, $inboxId, 'Only news.');

        $text = implode("\n", $this->linesFor($agent));

        $this->assertStringContainsString('Which fence?', $text);
        $this->assertStringContainsString($user->name(), $text);
        $this->assertStringNotContainsString('Which gate?', $text);
        $this->assertStringNotContainsString('Only news.', $text);
    }

    public function test_five_stand_there_the_longest_waiting_first_and_the_others_are_counted(): void
    {
        [$agent, , $inboxId] = $this->chat();

        foreach (range(1, 7) as $number) {
            $this->travel(1)->seconds();
            $this->asked($agent, $inboxId, "Question {$number}?");
        }

        $lines = $this->linesFor($agent);
        $text = implode("\n", $lines);

        $this->assertCount(6, $lines);
        $this->assertMatchesRegularExpression('/Question 1\?.*Question 5\?/s', $text);
        $this->assertStringNotContainsString('Question 6?', $text);
        $this->assertSame(trans_choice('agents.overview.awaited_answers_left_out', 2), $lines[5]);
    }

    public function test_a_member_from_outside_this_journal_is_named_as_that(): void
    {
        $agent = $this->agentActor();
        $outsider = $this->outsider('Robin, your user', journalName: 'Ada');
        $inbox = $this->sharedInbox($outsider, $this->actor(), $agent);

        $this->asked($agent, $inbox->id, 'Which fence?');

        $label = __('agents.messages.text.outside_person', ['name' => 'Robin', 'journal' => 'Ada']);

        $this->assertStringContainsString($label, implode("\n", $this->linesFor($agent)));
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
     * A message of the writer that asks for an answer.
     */
    private function asked(Actor $writer, string $inboxId, string $words): MessageHeader
    {
        return $this->sent($writer, $inboxId, $words, requestsAnswer: new Some(true));
    }

    /**
     * A message the writer sends in the chat.
     *
     * @param  Actor  $writer
     * @param  string  $inboxId
     * @param  string  $words
     * @param  Option<string>  $repliesToMessageId
     * @param  Option<bool>  $requestsAnswer
     * @return MessageHeader
     */
    private function sent(
        Actor $writer,
        string $inboxId,
        string $words,
        Option $repliesToMessageId = new None(),
        Option $requestsAnswer = new None(),
    ): MessageHeader {
        $inboxes = $this->domain(InboxesApi::class);

        return $this->asActor($writer, static fn () => $inboxes->send(
            $inboxId,
            $words,
            $repliesToMessageId,
            requestsAnswer: $requestsAnswer,
        ));
    }

    /**
     * The lines the agent reads.
     *
     * @return list<string>
     */
    private function linesFor(Actor $agent): array
    {
        return $this->app->make(AwaitedAnswerSection::class)->linesFor($agent);
    }
}
