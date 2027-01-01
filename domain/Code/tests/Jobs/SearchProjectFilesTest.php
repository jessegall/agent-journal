<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Jobs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Code\Broadcasts\CodeAnswerShown;
use Domain\Code\Data\CodeSearchData;
use Domain\Code\Jobs\SearchProjectFiles;
use Domain\Code\Support\ProjectSearches;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectReadRefusal;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a search asks the reader and sends, and what a newer search or giving up leaves unsent.
 */
#[TestSubject(SearchProjectFiles::class)]
final class SearchProjectFilesTest extends EngineTestCase
{
    private const string VIEWER = 'viewer-1';

    /**
     * What the reader was asked.
     *
     * @var list<array<string, mixed>>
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

    public function test_it_asks_until_the_list_is_whole_and_sends_each_answer(): void
    {
        $this->answersWith([self::found(isReading: true), self::found(isReading: false)]);

        $handle = $this->begin('rdp', again: true);

        $this->search($handle);

        $sent = $this->sent();

        $this->assertSame([true, false], array_column($this->asked, 'again'));
        $this->assertSame(['rdp', 'rdp'], array_column($this->asked, 'query'));
        $this->assertCount(2, $sent);
        $this->assertSame($handle, $sent[1]->broadcastWith()['path']);
        $this->assertSame('a.ts', $sent[1]->broadcastWith()['answer']['names']['files'][0]['path']);
    }

    public function test_a_newer_search_takes_the_place_of_an_older_one(): void
    {
        $this->answersWith([self::found(isReading: false)]);

        $older = $this->begin('inv');
        $newer = $this->begin('invoice');

        $this->search($older);
        $this->search($newer);

        $this->assertSame(['invoice'], array_column($this->asked, 'query'));
        $this->assertCount(1, $this->sent());
    }

    public function test_an_answer_that_comes_after_giving_up_is_dropped_and_nothing_more_is_asked(): void
    {
        $handle = $this->begin('a');

        $this->answersWith(
            [self::found(isReading: true)],
            fn () => $this->searches()->cancel(self::VIEWER, self::place()),
        );
        $this->search($handle);

        $this->assertCount(1, $this->asked);
        $this->assertSame([], $this->sent());
    }

    public function test_after_its_time_it_goes_on_as_a_new_job_that_holds_no_words(): void
    {
        $this->freezeTime();
        $this->answersWith([self::found(isReading: true)], fn () => $this->travel(30)->seconds());

        $handle = $this->begin('secret');
        $job = new SearchProjectFiles(self::place(), self::VIEWER, $handle);

        Queue::fake([SearchProjectFiles::class]);
        $this->app->call($job->handle(...));

        $this->assertSame('files', $job->connection);
        $this->assertStringNotContainsString('secret', serialize($job));
        Queue::assertPushed(static fn (SearchProjectFiles $next): bool => $next->handle === $handle);
    }

    public function test_a_reader_that_is_not_able_says_so_once(): void
    {
        $this->answersWith([ProjectAnswer::refused(ProjectReadRefusal::NotAble)]);

        $this->search($this->begin('a'));

        $this->assertSame([ProjectReadRefusal::NotAble], $this->refusals());
    }

    public function test_while_the_machine_prepares_it_says_so_and_tries_again(): void
    {
        $this->answersWith([ProjectAnswer::preparing(ProjectReadRefusal::NotConnected)]);

        $handle = $this->begin('a');
        $job = new SearchProjectFiles(self::place(), self::VIEWER, $handle)->withFakeQueueInteractions();

        $this->app->call($job->handle(...));

        $job->assertReleased(2);
        $this->assertSame([ProjectReadRefusal::Preparing], $this->refusals());
    }

    public function test_a_search_for_text_goes_on_where_each_slice_ended_until_no_file_is_left(): void
    {
        $this->answersWith([self::matched(next: '0:b.ts'), self::matched()]);

        $handle = strtolower((string) Str::ulid());
        $this->searches()->begin(self::VIEWER, self::place(), new CodeSearchData($handle, 'sent', inText: true));
        $this->search($handle);

        $this->assertSame(['text', 'text'], array_column($this->asked, 'ask'));
        $this->assertSame('0:b.ts', $this->asked[1]['cursor']);
        $this->assertCount(2, $this->sent());
    }

    public function test_a_search_for_usages_names_the_place_and_goes_on_until_no_file_is_left(): void
    {
        $this->answersWith([self::used(next: '0:b.php'), self::used()]);

        $handle = strtolower((string) Str::ulid());
        $sought = new CodeSearchData($handle, '', usagesOf: new Some('a.php'), line: 3, column: 7);
        $this->searches()->begin(self::VIEWER, self::place(), $sought);
        $this->search($handle);

        $this->assertSame(['usages', 'usages'], array_column($this->asked, 'ask'));
        $this->assertSame(['a.php', 'a.php'], array_column($this->asked, 'path'));
        $this->assertSame([3, 7], [$this->asked[0]['line'], $this->asked[0]['column']]);
        $this->assertSame('0:b.php', $this->asked[1]['cursor']);
        $this->assertSame('new', $this->sent()[0]->broadcastWith()['answer']['usages']['rows'][0]['role']);
    }

    private static function used(string $next = ''): ProjectAnswer
    {
        $row = ['path' => 'a.php', 'line' => 3, 'text' => 'new Invoice', 'marks' => [4, 11], 'role' => 'new'];
        $usages = [
            'subjects' => ['Billing\\Invoice'],
            'rows' => [[...$row, 'doubt' => null]],
            'searched' => 1,
            'total' => 2,
            'skipped' => 0,
            'isReading' => false,
            'isCut' => false,
            ...($next === '' ? [] : ['next' => $next]),
        ];

        return ProjectAnswer::fromReply(json_encode(['usages' => $usages], JSON_THROW_ON_ERROR));
    }

    private static function matched(string $next = ''): ProjectAnswer
    {
        $text = [
            'matches' => [['path' => 'a.ts', 'line' => 1, 'text' => 'sent', 'marks' => [0, 4]]],
            'searched' => 1,
            'total' => 2,
            'skipped' => 0,
            'isReading' => false,
            'isCut' => false,
            ...($next === '' ? [] : ['next' => $next]),
        ];

        return ProjectAnswer::fromReply(json_encode(['text' => $text], JSON_THROW_ON_ERROR));
    }

    private function begin(string $query, bool $again = false): string
    {
        $handle = strtolower((string) Str::ulid());

        $this->searches()->begin(self::VIEWER, self::place(), new CodeSearchData($handle, $query, again: $again));

        return $handle;
    }

    private function search(string $handle): void
    {
        Queue::connection('sync')->push(new SearchProjectFiles(self::place(), self::VIEWER, $handle));
    }

    private function searches(): ProjectSearches
    {
        return $this->app->make(ProjectSearches::class);
    }

    /**
     * @return list<CodeAnswerShown>
     */
    private function sent(): array
    {
        return Event::dispatched(CodeAnswerShown::class)->flatten()->values()->all();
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
        return FilesPlace::ofProject('project-1');
    }

    private static function found(bool $isReading): ProjectAnswer
    {
        $names = [
            'files' => [['path' => 'a.ts', 'marks' => [0]]],
            'more' => 0,
            'listed' => 1,
            'isReading' => $isReading,
            'isCut' => false,
            'isRestarted' => false,
        ];

        return ProjectAnswer::fromReply(json_encode(['names' => $names], JSON_THROW_ON_ERROR));
    }

    /**
     * Has the reader give these answers in turn, doing something first while it works.
     *
     * @param  list<ProjectAnswer>  $answers
     * @param  Closure|null  $meanwhile
     */
    private function answersWith(array $answers, Closure|null $meanwhile = null): void
    {
        $reply = function (ProjectQuestion $question) use (&$answers, $meanwhile): ProjectAnswer {
            $this->asked[] = $question->body();

            $meanwhile?->__invoke();

            return array_shift($answers);
        };

        $this->app->instance(ProjectFileReader::class, new readonly class($reply) implements ProjectFileReader
        {
            public function __construct(private Closure $reply) {}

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
            public function copyOf(string $projectId, string $agentActorId): Option
            {
                return new None();
            }

            #[Override]
            public function hasProgram(): bool
            {
                return true;
            }

            #[Override]
            public function programSignals(): array
            {
                return [];
            }

            #[Override]
            public function fetchProgramAgain(): void {}
        });
    }
}
