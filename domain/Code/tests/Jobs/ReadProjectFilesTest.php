<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Jobs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Code\Broadcasts\CodeAnswerShown;
use Domain\Code\Jobs\ReadProjectFiles;
use Domain\Code\Support\KeptAnswers;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectReadRefusal;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Override;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

/**
 * What opening a folder and a file costs: one question to the reader and one broadcast for each.
 */
#[TestSubject(ReadProjectFiles::class)]
final class ReadProjectFilesTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsStorage;

    private const string PROJECT = 'project-1';

    private const string VIEWER = 'viewer-1';

    private const string FOLDER = '{"folder":{"entries":[{"name":"a.ts","type":"file","isPrivate":false}],"isCut":false}}';

    /**
     * What the reader was asked.
     *
     * @var list<string>
     */
    private array $asked = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CodeAnswerShown::class]);
    }

    public function test_a_folder_and_a_file_are_one_question_and_one_broadcast_each(): void
    {
        $this->answersWith(['folder:web' => self::FOLDER, 'file:web/a.ts' => self::fileOf('const a = 1;')]);

        $this->read(ProjectQuestion::folder('web'), ProjectQuestion::file('web/a.ts'));

        $sent = $this->sent();

        $this->assertSame(['folder:web', 'file:web/a.ts'], $this->asked);
        $this->assertCount(2, $sent);
        $this->assertSame([self::VIEWER], $sent[0]->viewerIds);
        $this->assertSame('a.ts', $sent[0]->broadcastWith()['answer']['folder']['entries'][0]['name']);
        $this->assertSame('const a = 1;', $sent[1]->broadcastWith()['answer']['file']['text']);
    }

    public function test_forty_one_paths_look_the_project_and_its_files_up_as_often_as_one(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Http::fake(['http://files/*' => Http::response('{"refused":"private"}')]);
        $this->freezeTime();

        $ofOne = $this->lookupsFor($project->id, 1);

        $this->assertNotSame(0, $ofOne['projects']);
        $this->assertSame($ofOne, $this->lookupsFor($project->id, 41));
        Http::assertSentCount(42);
    }

    public function test_a_file_too_big_for_a_broadcast_is_kept_for_the_page_and_a_small_one_is_not(): void
    {
        $text = str_repeat('a', 20_000);
        $big = ProjectQuestion::file('big.ts');
        $small = ProjectQuestion::file('small.ts');

        $this->answersWith(['file:big.ts' => self::fileOf($text), 'file:small.ts' => self::fileOf('a')]);
        $this->read($big, $small);

        $kept = $this->app->make(KeptAnswers::class)->answersTo(self::place(), [$big, $small]);

        $this->assertNull($this->sent()[0]->broadcastWith()['answer']);
        $this->assertSame(['big.ts'], array_column($kept, 'path'));
        $this->assertSame($text, $kept[0]['file']['text']);
        $this->assertSame([], $this->app->make(KeptAnswers::class)->answersTo(FilesPlace::ofProject('project-2'), [$big]));
    }

    public function test_the_files_of_a_copy_are_never_taken_for_those_of_the_project(): void
    {
        $question = ProjectQuestion::file('big.ts');
        $copy = FilesPlace::ofCopy(self::PROJECT, 'agent-1', new None());

        $this->answersWith(['file:big.ts' => self::fileOf(str_repeat('a', 20_000))]);

        Queue::connection('sync')->push(new ReadProjectFiles($copy, self::VIEWER, [$question]));

        $kept = $this->app->make(KeptAnswers::class);

        $this->assertSame($copy->key(), $this->sent()[0]->broadcastWith()['filesKey']);
        $this->assertNotSame(self::PROJECT, $copy->key());
        $this->assertCount(1, $kept->answersTo($copy, [$question]));
        $this->assertSame([], $kept->answersTo(self::place(), [$question]));
    }

    public function test_while_the_machine_prepares_it_says_so_for_everything_and_asks_once(): void
    {
        $this->answersWith(['folder:' => '{"refused":"preparing"}']);

        $this->read(ProjectQuestion::folder(''), ProjectQuestion::file('a.ts'));

        $this->assertSame(['folder:'], $this->asked);
        $this->assertSame([ProjectReadRefusal::Preparing, ProjectReadRefusal::Preparing], $this->refusals());
    }

    public function test_after_its_last_try_it_says_why_the_program_never_answered(): void
    {
        $this->answersAlways(ProjectAnswer::preparing(ProjectReadRefusal::ProgramUnavailable));
        $job = new ReadProjectFiles(self::place(), self::VIEWER, [ProjectQuestion::folder('')]);
        $job->tries = 1;

        Queue::connection('sync')->push($job);

        $this->assertSame([ProjectReadRefusal::ProgramUnavailable], $this->refusals());
    }

    public function test_a_person_who_asks_again_has_the_program_fetched_again(): void
    {
        $this->answersWith(['folder:' => '{"refused":"private"}']);
        $place = self::place();

        Queue::connection('sync')->push(new ReadProjectFiles($place, self::VIEWER, [ProjectQuestion::folder('')], true));
        $this->read(ProjectQuestion::folder(''));

        $this->assertSame(1, $this->fetchedAgain);
    }

    public function test_while_the_service_is_down_it_says_so_and_tries_again_less_often(): void
    {
        $this->answersAlways(ProjectAnswer::refused(ProjectReadRefusal::ServiceUnreachable));
        $questions = [ProjectQuestion::folder(''), ProjectQuestion::file('a.ts')];
        $job = new ReadProjectFiles(self::place(), self::VIEWER, $questions)->withFakeQueueInteractions();

        $this->app->call($job->handle(...));

        $job->assertReleased(20);
        $unreachable = ProjectReadRefusal::ServiceUnreachable;
        $this->assertSame([$unreachable, $unreachable], $this->refusals());
    }

    public function test_it_reads_on_a_line_of_its_own_and_hands_on_what_is_left_after_its_time(): void
    {
        $this->answersWith(['file:a.ts' => self::fileOf('a'), 'file:b.ts' => self::fileOf('b')], seconds: 9);

        Queue::fake([ReadProjectFiles::class]);

        $questions = array_map(ProjectQuestion::file(...), ['a.ts', 'b.ts', 'a.ts', 'b.ts', 'a.ts']);
        $job = new ReadProjectFiles(self::place(), self::VIEWER, $questions, readName: new Some('r1'));

        $this->app->call($job->handle(...));

        $this->assertSame('files', $job->connection);
        $this->assertSame('r1', $this->sent()[0]->broadcastWith()['read']);
        $this->assertCount(3, $this->sent());
        Queue::assertPushed(ReadProjectFiles::class, 1);
        Queue::assertPushed(
            static fn (ReadProjectFiles $next): bool => $next->questions == array_slice($questions, 3)
                && $next->viewerId === self::VIEWER
                && $next->readName->getOrElse('') === 'r1',
        );
    }

    public function test_a_question_that_breaks_the_reader_is_refused_alone_and_the_rest_is_read(): void
    {
        Exceptions::fake();
        $this->answersWith(['file:a.ts' => self::fileOf('a'), 'file:c.ts' => self::fileOf('c')]);

        $this->read(ProjectQuestion::file('a.ts'), ProjectQuestion::file('b.ts'), ProjectQuestion::file('c.ts'));

        $this->assertSame(['file:a.ts', 'file:b.ts', 'file:c.ts'], $this->asked);
        $this->assertSame(['a.ts' => 'answered', 'b.ts' => 'unreadable', 'c.ts' => 'answered'], $this->outcomes());
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_what_was_read_is_not_read_or_refused_again_while_the_rest_waits(): void
    {
        Queue::fake([ReadProjectFiles::class]);

        foreach (['preparing', 'service_unreachable'] as $refusal) {
            $this->answersWith(['file:a.ts' => self::fileOf('a'), 'file:b.ts' => '{"refused":"'.$refusal.'"}']);
            Event::fake([CodeAnswerShown::class]);

            $questions = array_map(ProjectQuestion::file(...), ['a.ts', 'b.ts', 'c.ts']);
            $job = new ReadProjectFiles(self::place(), self::VIEWER, $questions, readName: new Some('r1'));

            $this->app->call($job->handle(...));

            $this->assertSame(['a.ts' => 'answered'], $this->outcomes());
            Queue::assertPushed(
                static fn (ReadProjectFiles $next): bool => $next->questions == array_slice($questions, 1)
                    && $next->readName->getOrElse('') === 'r1',
            );
        }
    }

    public function test_a_job_that_fails_says_so_with_the_name_of_its_read(): void
    {
        $job = new ReadProjectFiles(self::place(), self::VIEWER, [ProjectQuestion::file('a.ts')], readName: new Some('r1'));

        $job->failed();

        $this->assertSame([ProjectReadRefusal::Unreadable], $this->refusals());
        $this->assertSame('r1', $this->sent()[0]->broadcastWith()['read']);
    }

    private int $fetchedAgain = 0;

    /**
     * How often each table of the project is asked while one job reads so many files.
     *
     * @return array<string, int>
     */
    private function lookupsFor(string $projectId, int $count): array
    {
        $questions = array_map(
            static fn (int $number): ProjectQuestion => ProjectQuestion::file("{$number}.ts"),
            range(1, $count),
        );
        $job = new ReadProjectFiles(FilesPlace::ofProject($projectId), self::VIEWER, $questions);
        $asked = $this->questionsOf(static fn () => Queue::connection('sync')->push($job));
        $lookups = [];

        foreach (['projects', 'project_links', 'project_storages'] as $table) {
            $lookups[$table] = count(array_filter($asked, static fn (string $sql): bool => str_contains(
                $sql,
                "from \"{$table}\"",
            )));
        }

        return $lookups;
    }

    private function read(ProjectQuestion ...$questions): void
    {
        Queue::connection('sync')->push(new ReadProjectFiles(self::place(), self::VIEWER, array_values($questions)));
    }

    /**
     * @return list<CodeAnswerShown>
     */
    private function sent(): array
    {
        return Event::dispatched(CodeAnswerShown::class)->flatten()->values()->all();
    }

    /**
     * What each path was sent.
     *
     * @return array<string, string>
     */
    private function outcomes(): array
    {
        $outcomes = [];

        foreach ($this->sent() as $shown) {
            $refusal = $shown->answer->refusal->map(static fn (ProjectReadRefusal $why): string => $why->value);
            $outcomes[$shown->answer->path] = $refusal->getOrElse('answered');
        }

        return $outcomes;
    }

    /**
     * @return list<ProjectReadRefusal>
     */
    private function refusals(): array
    {
        return array_map(
            static fn (CodeAnswerShown $shown): ProjectReadRefusal => $shown->answer->refusal->get(),
            $this->sent(),
        );
    }

    private static function place(): FilesPlace
    {
        return FilesPlace::ofProject(self::PROJECT);
    }

    private static function fileOf(string $text): string
    {
        return json_encode(['file' => ['type' => 'text', 'version' => 'v1', 'text' => $text]], JSON_THROW_ON_ERROR);
    }

    /**
     * Has the reader give these replies; any other question breaks it.
     *
     * @param  array<string, string>  $replies
     * @param  int  $seconds  how long each answer takes
     */
    private function answersWith(array $replies, int $seconds = 0): void
    {
        $this->freezeTime();

        $reply = function (ProjectQuestion $question) use ($replies, $seconds): ProjectAnswer {
            $this->travel($seconds)->seconds();

            $key = "{$question->type->value}:{$question->path}";
            $this->asked[] = $key;

            return ProjectAnswer::fromReply($replies[$key] ?? throw new RuntimeException('Nobody answers.'));
        };

        $this->bindReader($reply);
    }

    private function answersAlways(ProjectAnswer $answer): void
    {
        $this->bindReader(static fn (): ProjectAnswer => $answer);
    }

    private function bindReader(\Closure $reply): void
    {
        $fetchesAgain = function (): void {
            $this->fetchedAgain++;
        };

        $this->app->instance(ProjectFileReader::class, new readonly class($reply, $fetchesAgain) implements ProjectFileReader
        {
            public function __construct(private \Closure $reply, private \Closure $fetchesAgain) {}

            #[Override]
            public function read(FilesPlace $place, ProjectQuestion $question): ProjectAnswer
            {
                return ($this->reply)($question);
            }

            #[Override]
            public function folderOf(string $projectId): FilesPlace
            {
                return FilesPlace::ofProject($projectId);
            }

            #[Override]
            public function hasProgram(): bool
            {
                return false;
            }

            #[Override]
            public function programSignals(): array
            {
                return [];
            }

            #[Override]
            public function fetchProgramAgain(): void
            {
                ($this->fetchesAgain)();
            }

            #[Override]
            public function copyOf(string $projectId, string $agentActorId): Option
            {
                return new None();
            }
        });
    }
}
