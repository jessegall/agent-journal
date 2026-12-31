<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Enums\ProgramSystem;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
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
        });
    }
}
