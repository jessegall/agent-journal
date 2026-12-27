<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Controllers\Hooks\RunTextController;
use Carbon\CarbonImmutable;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;
use Override;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunTextController::class)]
final class RunTextControllerTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * The token of the run.
     */
    private const string TOKEN = 'run-text-token';

    private RunOrigin $origin;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $command = new CreateDriverRunCommand(
            $actor->actorId(),
            InboxSubject::of($chat->id),
            DriverRun::hashOf(self::TOKEN),
            TerminalDriver::class,
            workingFolder: None::create(),
        );

        $run = $this->dispatch($command);

        $this->origin = DriverRun::query()->findOrFail($run->id)->origin();
    }

    public function test_the_lines_show_in_the_chat_while_they_come_in_until_they_stand_in_a_message(): void
    {
        $this->report('first', 0, "I look at\n")->assertNoContent();
        $this->report('first', 1, 'the folder.')->assertNoContent();
        $this->report('second', 0, 'It is there.')->assertNoContent();
        $this->report('second', 1, '')->assertNoContent();

        $texts = $this->app->make(RunTextLog::class);

        $this->assertSame(["I look at\nthe folder.", 'It is there.'], $texts->textsOf($this->origin));
        $this->assertCount(2, $this->shown());

        $texts->clear($this->origin);

        $this->assertSame([], $texts->textsOf($this->origin));
        $this->assertCount(0, $this->shown());
    }

    public function test_the_line_shown_while_the_agent_writes_goes_away_with_its_reply_and_a_late_one_never_shows(): void
    {
        $texts = $this->app->make(RunTextLog::class);

        $this->report('first', 0, 'I look at the folder.')->assertNoContent();

        $this->assertCount(1, $this->shown());

        $writtenAt = now()->toIso8601String();

        $texts->noteReply($this->origin, []);

        $this->assertCount(0, $this->shown());

        $this->withToken(self::TOKEN)->postJson('/run-texts', [
            'textId' => 'late',
            'index' => 0,
            'words' => 'Then I send it.',
            'writtenAt' => $writtenAt,
        ])->assertNoContent();

        $this->assertCount(0, $this->shown());
        $this->assertSame([], $texts->textsOf($this->origin));
    }

    public function test_a_piece_sent_twice_counts_once_and_one_that_comes_late_stands_where_it_belongs(): void
    {
        $this->report('first', 0, 'One ')->assertNoContent();
        $this->report('first', 2, 'three.')->assertNoContent();
        $this->report('first', 0, 'One ')->assertNoContent();
        $this->report('first', 1, 'two ')->assertNoContent();

        $this->assertSame(['One two three.'], $this->app->make(RunTextLog::class)->textsOf($this->origin));
        $this->assertCount(1, $this->shown());
    }

    public function test_text_counts_as_written_only_once_its_writer_wrote_it(): void
    {
        $texts = $this->app->make(RunTextLog::class);
        $this->report('first', 0, 'I look at the folder.')->assertNoContent();

        $texts->writeUnwritten($this->origin, static fn (string $unwritten): bool => false);
        $this->assertThrows(fn () => $texts->writeUnwritten(
            $this->origin,
            static fn (string $unwritten): bool => throw new RuntimeException('The message could not be sent.'),
        ), RuntimeException::class);

        $this->assertSame(['I look at the folder.'], $texts->textsOf($this->origin));

        $written = [];
        $texts->writeUnwritten($this->origin, static function (string $unwritten) use (&$written): bool {
            $written[] = $unwritten;

            return true;
        });

        $this->assertSame(['I look at the folder.'], $written);
        $this->assertSame([], $texts->textsOf($this->origin));
    }

    public function test_the_writer_gets_when_each_unwritten_text_was_written(): void
    {
        $texts = $this->app->make(RunTextLog::class);

        $this->reportAt('2026-12-22T03:10:00+00:00');
        $this->report('second', 0, 'Then I send it.')->assertNoContent();

        $this->assertSame(['2026-12-22T03:10:00+00:00', 'unknown'], $this->writtenTimesOf($texts));
    }

    public function test_a_text_that_comes_under_a_cleared_name_has_its_own_moment(): void
    {
        $texts = $this->app->make(RunTextLog::class);

        $this->reportAt('2026-12-22T03:10:00+00:00');
        $texts->clear($this->origin);
        $this->reportAt('2026-12-22T04:00:00+00:00');

        $this->assertSame(['2026-12-22T04:00:00+00:00'], $this->writtenTimesOf($texts));
    }

    public function test_a_text_with_an_access_key_is_not_passed_on(): void
    {
        $this->report('first', 0, 'Use ghp_'.str_repeat('a', 24))->assertNoContent();

        $this->assertSame([], $this->app->make(RunTextLog::class)->textsOf($this->origin));
        $this->assertCount(0, $this->shown());
    }

    public function test_lines_without_the_token_of_an_open_run_are_refused(): void
    {
        $this->withToken('nobody')->postJson('/run-texts', [])->assertUnauthorized();
    }

    /**
     * Reports the first text of the run, written at the moment.
     */
    private function reportAt(string $moment): void
    {
        $this->withToken(self::TOKEN)->postJson('/run-texts', [
            'textId' => 'first',
            'index' => 0,
            'words' => 'I look at the folder.',
            'writtenAt' => $moment,
        ])->assertNoContent();
    }

    /**
     * When each text that stands in no message yet was written, as its writer gets it.
     *
     * @return list<string>
     */
    private function writtenTimesOf(RunTextLog $texts): array
    {
        $times = [];

        $texts->writeUnwritten($this->origin, static function (
            string $unwritten,
            Option $writtenAt,
        ) use (&$times): bool {
            $times[] = $writtenAt
                ->map(static fn (CarbonImmutable $time): string => $time->toIso8601String())
                ->getOrElse('unknown');

            return true;
        });

        return $times;
    }

    /**
     * Reports the next lines of a text, as the hook relay does.
     *
     * @return TestResponse<Response>
     */
    private function report(string $textId, int $index, string $words): TestResponse
    {
        return $this->withToken(self::TOKEN)->postJson('/run-texts', [
            'textId' => $textId,
            'index' => $index,
            'words' => $words,
        ]);
    }

    /**
     * The blocks the chat shows of what the agent writes.
     *
     * @return list<mixed>
     */
    private function shown(): array
    {
        $text = $this->app->make(AgentTextFeed::class)->textOf($this->origin);

        return $text->map(static fn ($written): array => $written->blocks)->getOrElse([]);
    }
}
