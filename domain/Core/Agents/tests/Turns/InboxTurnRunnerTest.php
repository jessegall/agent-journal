<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Turns;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Contracts\SessionRunner;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(InboxTurnRunner::class)]
final class InboxTurnRunnerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsOutsiders;

    /**
     * What the agent wrote on the way to its answer.
     */
    private const string ON_THE_WAY = 'I open the key file.';

    public function test_a_user_alone_gets_all_an_agent_wrote_in_its_turn(): void
    {
        $bodies = $this->bodiesAfterTurnWith($this->actor(), new Some('Port 8080.'));

        $this->assertSame([self::ON_THE_WAY."\n\nPort 8080."], $bodies);
    }

    public function test_where_someone_of_another_journal_reads_along_only_the_closing_words_are_written(): void
    {
        $bodies = $this->bodiesAfterTurnWith($this->outsider(), new Some('Port 8080.'));

        $this->assertSame(['Port 8080.'], $bodies);
    }

    public function test_where_someone_of_another_journal_reads_along_a_turn_without_closing_words_writes_nothing(): void
    {
        $this->assertSame([], $this->bodiesAfterTurnWith($this->outsider(), None::create()));
    }

    public function test_a_turn_nobody_asked_for_that_adds_nothing_writes_nothing(): void
    {
        $nothingNew = new Some(TurnReply::NOTHING_NEW);

        $this->assertSame([], $this->bodiesAfterTurnWith($this->actor(), $nothingNew, onTheWay: []));
    }

    public function test_a_turn_that_only_says_it_is_done_still_answers_who_asked(): void
    {
        $user = $this->actor();
        $nothingNew = new Some(TurnReply::NOTHING_NEW);

        $bodies = $this->bodiesAfterTurnWith($user, $nothingNew, onTheWay: [], question: new Some('Close the port.'));

        $this->assertSame(['Close the port.', TurnReply::NOTHING_NEW], $bodies);
    }

    /**
     * What stands in the inbox the agent shares with the other one, after a turn that closed with the words.
     *
     * @param  Actor  $other
     * @param  Option<string>  $closingWords
     * @param  list<string>  $onTheWay  what the agent wrote before its closing words
     * @param  Option<string>  $question  what the other one asked before the turn
     * @return list<string>
     */
    private function bodiesAfterTurnWith(
        Actor $other,
        Option $closingWords,
        array $onTheWay = [self::ON_THE_WAY],
        Option $question = new None(),
    ): array {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->sharedInbox($other, $agent)->id;
        $origin = $this->runOf($agent, $inboxId);

        $requestIds = [];

        foreach ($question as $words) {
            $requestIds[$this->asActor($other, static fn (): string => $inboxes->send($inboxId, $words)->id)] = 1;
        }

        $text = implode("\n\n", [...$onTheWay, ...$closingWords]);
        $sessions = $this->createStub(SessionRunner::class);

        $sessions->method('request')->willReturn(new Some(new TurnReply($origin, $text, $closingWords)));

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $inboxId);

        $this->asActor($agent, static fn () => $runner->run($agent->actorId(), $inboxId, $settings, 'Which port?', $requestIds));

        return $inboxes->findMessages(MessageFilters::inInbox($inboxId)->first(20))->pluck('body')->values()->all();
    }

    /**
     * The turn of the agent in the inbox.
     */
    private function runOf(Actor $agent, string $inboxId): RunOrigin
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            InboxSubject::of($inboxId),
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
        ));

        return DriverRun::query()->findOrFail($run->id)->origin();
    }
}
