<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Enums\ProgramSystem;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ProgramDownload;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\LinkedFolderState;
use Domain\Projects\Enums\ProjectReadRefusal;
use Domain\Projects\Tests\Support\PostsWithFolderKey;
use Domain\Terminals\Http\Extensions\TerminalFolderReader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

/**
 * What it takes to read a folder a terminal is connected in: one start, and then one request for each question.
 */
#[TestSubject(TerminalFolderReader::class)]
final class TerminalFolderReaderTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use PostsWithFolderKey;
    use ReachesConnectionService;

    private const string LINK = 'link-1';

    private TerminalChat $chat;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->chat = TerminalChat::query()->forRun($this->startedChat()->id)->firstOrFail();

        $this->holdProgram(new Some($this->program()));
    }

    public function test_a_question_is_one_request_and_starts_nothing(): void
    {
        Http::fake(['connections:54714/*' => Http::response('{"refused":"private"}')]);
        $this->reachConnectionService();

        $answer = $this->reader()->ask($this->folder(), ProjectQuestion::file('.env'));

        $this->assertSame(ProjectReadRefusal::PrivateFile, $answer->get()->refusal->get());
        Http::assertSentCount(1);
        $this->assertSame([], $this->starts());
    }

    public function test_a_folder_nobody_reads_yet_gives_no_answer(): void
    {
        Http::fake(['connections:54714/*' => Http::response('', 503)]);
        $this->reachConnectionService();

        $this->assertTrue($this->reader()->ask($this->folder(), ProjectQuestion::folder(''))->isEmpty());
    }

    public function test_each_start_gives_one_key_the_service_gets_only_the_digest_of(): void
    {
        $this->reachConnectionService();

        $this->assertTrue($this->takeKey()->isEmpty());

        $this->reader()->start($this->folder());

        Http::assertSentCount(1);

        $key = $this->takeKey()->get();

        Http::assertSentCount(1);

        $start = $this->app->make(TerminalProcessQueue::class)->take($this->chat->driver_run_id, [], [])->starts[0];
        $announced = Http::recorded(static fn (Request $request): bool => $request->method() === 'PUT')->sole()[0];

        $this->assertSame(['key' => hash('sha256', $key)], $announced->data());
        $this->assertNotSame($key, $start->key);
        $this->assertTrue($this->takeKey()->isEmpty());
    }

    public function test_a_service_that_takes_no_key_starts_nothing_and_the_next_try_starts_it(): void
    {
        Http::fake(['connections:54714/*' => Http::sequence()->push('', 503)->push('')]);
        $this->reachConnectionService();

        $this->reader()->start($this->folder());

        $this->assertSame([], $this->starts());
        $this->assertTrue($this->takeKey()->isEmpty());

        $this->reader()->start($this->folder());

        $this->assertCount(1, $this->starts());
    }

    public function test_the_machine_fetches_the_key_with_the_key_of_the_folder(): void
    {
        $this->reachConnectionService();

        [$project, $code] = $this->waitingProjectWithoutFolder($this->actor());

        $this->sendReport($project, $code);

        $link = $this->linkOf($project);
        $linkKey = $link->confirmedFolder()->get()->linkKey;

        $this->reader()->start(LinkedFolder::at($this->chat->project_id, $linkKey, '/work'));

        $answer = $this->postWith($link->key()->get(), "/projects/link/files?folder={$linkKey}")->assertOk();
        $announced = Http::recorded(static fn (Request $request): bool => $request->method() === 'PUT')->sole()[0];

        $this->assertSame(['key' => hash('sha256', trim($answer->getContent()))], $announced->data());
    }

    public function test_it_starts_the_program_once(): void
    {
        $this->reachConnectionService();

        $state = $this->reader()->start($this->folder("/work/it's here"));

        $this->reader()->start($this->folder("/work/it's here"));

        $this->assertSame(LinkedFolderState::Preparing, $state);
        $this->assertCount(1, $this->starts());

        $start = $this->app->make(TerminalProcessQueue::class)->take($this->chat->driver_run_id, [], [])->starts[0];
        $this->assertStringContainsString("FOLDER='/work/it'\\''s here'", $start->command);
        $this->assertStringContainsString("DIGEST_mac_arm='".str_repeat('a', 64)."'", $start->command);
    }

    public function test_no_second_program_starts_while_the_first_still_runs_and_answers_nobody(): void
    {
        $this->reachConnectionService();
        $this->reader()->start($this->folder());

        $process = $this->starts()[0];
        $segments = $this->app->make(ShellSegmentCache::class);

        $segments->start($process, now()->getTimestamp());
        $this->travel(3)->minutes();
        $this->markConnected();

        $this->assertSame(LinkedFolderState::NotConnected, $this->reader()->start($this->folder()));
        $this->assertCount(1, $this->starts());

        $segments->stop($process, now()->getTimestamp(), 1);

        $this->assertSame(LinkedFolderState::Preparing, $this->reader()->start($this->folder()));
        $this->assertCount(2, $this->starts());
    }

    public function test_without_a_program_it_asks_for_one_and_without_a_terminal_it_is_not_connected(): void
    {
        $this->reachConnectionService();
        $this->holdProgram(new None());

        $this->assertSame(LinkedFolderState::Preparing, $this->reader()->start($this->folder()));
        $this->assertSame([], $this->starts());
        $this->assertSame(
            LinkedFolderState::NotConnected,
            $this->reader()->start(LinkedFolder::at(Str::lower((string) Str::ulid()), self::LINK, '/work')),
        );
    }

    public function test_a_program_that_could_not_be_fetched_says_so_until_the_terminal_closes(): void
    {
        $this->reachConnectionService();
        $version = $this->refuseProgram();

        $this->assertSame(LinkedFolderState::ProgramUnavailable, $this->reader()->start($this->folder()));
        $this->assertSame([], $this->starts());

        $this->markConnected(false);
        $this->assertSame(LinkedFolderState::NotConnected, $this->reader()->start($this->folder()));

        $this->assertTrue(MachineProgram::isRefused($version));
    }

    public function test_an_editor_that_stands_open_ten_minutes_fetches_a_missing_program_once_a_minute(): void
    {
        $this->reachConnectionService();
        $this->refuseProgram();
        $this->travel(1)->minutes();
        Http::fake(['github.com/*' => Http::response('', 404), '*' => Http::response('', 204)]);
        $this->freezeTime();

        for ($try = 0; $try < 300; $try++) {
            $this->markConnected();
            $this->reader()->start($this->folder());
            $this->travel(2)->seconds();
        }

        $this->assertCount(10, Http::recorded(
            static fn (Request $request): bool => str_ends_with($request->url(), '/manifest.json')
                && str_contains($request->url(), 'github.com'),
        ));
    }

    #[WritesRecords('a chat whose agent was given a copy of the folder')]
    public function test_a_copy_says_that_the_program_could_not_be_fetched(): void
    {
        Http::fake(['connections:54714/*' => Http::response('', 503)]);
        $this->reachConnectionService();
        $this->refuseProgram();
        TerminalChat::query()->whereKey($this->chat->id)->update(['is_in_copy' => true]);
        $place = FilesPlace::ofCopy($this->chat->project_id, $this->chat->agent_actor_id, new None());

        $answer = $this->app->make(ProjectFileReader::class)->read($place, ProjectQuestion::folder(''));

        $this->assertSame(ProjectReadRefusal::ProgramUnavailable, $answer->refusal->get());
    }

    public function test_a_service_that_refuses_twice_in_a_row_counts_as_down_until_it_is_back(): void
    {
        $isDown = true;
        Http::fake(['connections:54714/*' => static function () use (&$isDown) {
            return Http::response('', $isDown ? 503 : 204);
        }]);
        $this->reachConnectionService();

        $this->assertSame(LinkedFolderState::Preparing, $this->reader()->start($this->folder()));
        $this->assertSame(LinkedFolderState::ServiceUnreachable, $this->reader()->start($this->folder()));
        $this->assertSame([], $this->starts());

        $isDown = false;

        $this->assertSame(LinkedFolderState::Preparing, $this->reader()->start($this->folder()));
        $this->assertCount(1, $this->starts());
    }

    public function test_a_service_that_answers_between_two_refusals_is_not_down(): void
    {
        $status = 503;
        Http::fake(['connections:54714/*' => static function () use (&$status) {
            return Http::response('', $status);
        }]);
        $this->reachConnectionService();

        $this->reader()->start($this->folder());
        $status = 204;
        $this->reader()->start($this->folder());
        $status = 503;

        $this->assertSame(LinkedFolderState::Preparing, $this->reader()->start($this->folder('/other')));
    }

    public function test_a_service_that_does_not_answer_at_all_is_no_answer_and_then_down(): void
    {
        Http::fake(['connections:54714/*' => Http::failedConnection()]);
        $this->reachConnectionService();

        $this->assertTrue($this->reader()->ask($this->folder(), ProjectQuestion::folder(''))->isEmpty());

        $this->reader()->start($this->folder());

        $this->assertSame(LinkedFolderState::ServiceUnreachable, $this->reader()->start($this->folder()));
    }

    public function test_each_link_has_a_connection_and_a_start_of_its_own(): void
    {
        Http::fake(['connections:54714/*' => Http::response('', 503)]);
        $this->reachConnectionService();

        foreach ([self::LINK, 'link-2'] as $linkKey) {
            $folder = LinkedFolder::at($this->chat->project_id, $linkKey, '/work');

            $this->assertTrue($this->reader()->ask($folder, ProjectQuestion::folder(''))->isEmpty());

            Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), "/folders/{$linkKey}/"));
        }
    }

    #[WritesRecords('a chat whose agent was given a copy of the folder')]
    public function test_the_copy_of_an_agent_is_read_through_its_own_terminal_alone(): void
    {
        $this->reachConnectionService();

        $agentActorId = $this->chat->agent_actor_id;

        $this->assertTrue($this->reader()->copyOf($agentActorId)->isEmpty());

        TerminalChat::query()->whereKey($this->chat->id)->update(['is_in_copy' => true, 'has_terminal_window' => false]);

        $copy = $this->reader()->copyOf($agentActorId)->get();

        $this->assertSame(LinkedFolderState::Preparing, $this->reader()->start($copy));

        $start = $this->app->make(TerminalProcessQueue::class)->take($this->chat->driver_run_id, [], [])->starts[0];
        $other = LinkedFolder::at('another-project', self::LINK, '/work');

        $this->assertStringContainsString("READS_COPY='yes'", $start->command);
        $this->assertStringNotContainsString("\nFOLDER=", $start->command);
        $this->assertStringContainsString("FOLDER_KEY='{$copy->linkKey}'", $start->command);
        $this->assertTrue($this->reader()->takeKey($other, $copy->linkKey)->isEmpty());
    }

    #[WritesRecords('a chat whose agent was given a copy of the folder')]
    public function test_the_machine_of_the_project_gets_the_key_of_a_copy(): void
    {
        $this->reachConnectionService();

        TerminalChat::query()->whereKey($this->chat->id)->update(['is_in_copy' => true]);

        $copy = $this->reader()->copyOf($this->chat->agent_actor_id)->get();

        $this->reader()->start($copy);

        $this->assertTrue($this->reader()->takeKey($this->folder(), $copy->linkKey)->isDefined());
    }

    #[WritesRecords('a chat whose agent was given a copy, and whose terminal is closed')]
    public function test_a_copy_whose_terminal_is_closed_is_not_connected(): void
    {
        $this->reachConnectionService();

        TerminalChat::query()->whereKey($this->chat->id)->update(['is_in_copy' => true, 'is_connected' => false]);

        $copy = $this->reader()->copyOf($this->chat->agent_actor_id)->get();

        $this->assertSame(LinkedFolderState::NotConnected, $this->reader()->start($copy));
        $this->assertSame([], $this->starts());
    }

    #[WritesRecords('a chat whose agent was given a copy of the folder')]
    public function test_a_terminal_in_a_copy_of_the_folder_is_not_used(): void
    {
        $this->reachConnectionService();

        TerminalChat::query()->whereKey($this->chat->id)->update(['is_in_copy' => true]);

        $this->assertSame(LinkedFolderState::NotConnected, $this->reader()->start($this->folder()));
        $this->assertSame([], $this->starts());
    }

    /**
     * The folder of the chat's project, as one link confirmed it.
     */
    private function folder(string $path = '/work'): LinkedFolder
    {
        return LinkedFolder::at($this->chat->project_id, self::LINK, $path);
    }

    /**
     * Has the terminal give a sign now, as an open one does all the time.
     */
    #[WritesRecords('a sign of the terminal, which comes with each request of its waiter')]
    private function markConnected(bool $isConnected = true): void
    {
        TerminalChat::query()->whereKey($this->chat->id)
            ->update(['connected_until' => now()->addMinutes(2), 'is_connected' => $isConnected]);
    }

    /**
     * Has the journal try for the shipped release and be refused, and returns its version.
     */
    private function refuseProgram(): string
    {
        $version = $this->app->make(ProgramDownload::class)->version();
        $this->app->forgetInstance(SealedProgramSource::class);

        MachineProgram::startFetch($version);
        MachineProgram::refuse($version, 'download');

        return $version;
    }

    /**
     * The key the machine of that folder gets for it.
     *
     * @return Option<string>
     */
    private function takeKey(): Option
    {
        return $this->reader()->takeKey($this->folder(), self::LINK);
    }

    private function reader(): TerminalFolderReader
    {
        return $this->app->make(TerminalFolderReader::class);
    }

    /**
     * The ids of the processes the terminal still has to start.
     *
     * @return list<string>
     */
    private function starts(): array
    {
        return $this->app->make(TerminalProcessQueue::class)->waitingStartsOf($this->chat->driver_run_id);
    }

    private function program(): SealedProgram
    {
        $systems = array_column(ProgramSystem::cases(), 'value');

        return new SealedProgram(
            '1.0.0',
            array_fill_keys($systems, str_repeat('a', 64)),
            array_fill_keys($systems, base_path('composer.json')),
        );
    }

    /**
     * Has the journal hold this release of the program.
     *
     * @param  Option<SealedProgram>  $program
     */
    private function holdProgram(Option $program): void
    {
        $this->app->instance(SealedProgramSource::class, new readonly class($program) implements SealedProgramSource
        {
            /**
             * @param  Option<SealedProgram>  $program
             */
            public function __construct(private Option $program) {}

            #[Override]
            public function sealed(): Option
            {
                return $this->program;
            }

            #[Override]
            public function fetch(): void {}

            #[Override]
            public function fetchAgain(): void {}

            #[Override]
            public function isRefused(): bool
            {
                return false;
            }
        });
    }
}
