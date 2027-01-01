<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Pages;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Closure;
use Domain\Code\Commands\ReplyToCodeComment\ReplyToCodeCommentCommand;
use Domain\Code\Data\CodeAnswerData;
use Domain\Code\Http\Pages\ProjectCodePage;
use Domain\Code\Jobs\ReadProjectFiles;
use Domain\Code\Jobs\SearchProjectFiles;
use Domain\Code\Support\KeptAnswers;
use Domain\Code\Support\ProjectSearches;
use Domain\Code\Tests\Support\SeedsCodeComments;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Models\Project;
use Domain\Projects\Policies\ProjectPolicy;
use Domain\Projects\Tests\Support\SeedsProjects;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectCodePage::class)]
final class ProjectCodePageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsCodeComments;
    use SeedsInbox;
    use SeedsProjects;

    public function test_it_opens_on_the_whole_screen_with_the_way_back_and_reads_no_file_itself(): void
    {
        $project = $this->project();

        Queue::fake([ReadProjectFiles::class]);

        $this->get("/projects/{$project->id}/code/web/src/a.ts")->assertOk()->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->component('code/Editor')
                ->where('isFullScreen', true)
                ->where('readLimits.mostFolders', 50)
                ->where('readLimits.mostFiles', 10)
                ->where('project.id', $project->id)
                ->where('project.name', $project->name)
                ->where('place.address', route('code.project', $project->id))
                ->where('place.backHref', route('projects.show', $project->id))
                ->where('hasProgram', false)
                ->where('chatPlace', null)
                ->where('tabMenu.groups.0.items.0.key', 'close')
                ->has('tabMenu.groups.0.items', 5)
                ->has('tabMenu.groups.1.items', 2)
                ->missing('isReading')
                ->missing('answers')
                ->etc(),
        );

        Queue::assertNotPushed(ReadProjectFiles::class);
    }

    public function test_the_project_is_looked_up_once_to_let_the_person_in_and_once_to_show_it(): void
    {
        $project = $this->project();
        $address = "/projects/{$project->id}/code";

        $this->get($address)->assertOk();
        $this->app->forgetScopedInstances();

        $asked = $this->lookupsIn(fn (): mixed => $this->get($address)->assertOk());

        $this->assertCount(2, $asked, implode("\n", $asked));

        $page = $this->get($address);
        $this->app->forgetScopedInstances();

        $reloaded = $this->lookupsIn(static fn (): mixed => $page->assertInertia(
            static fn (AssertableInertia $inertia) => $inertia->reloadOnly('project', static fn () => null),
        ));

        $this->assertCount(2, $reloaded, implode("\n", $reloaded));
    }

    public function test_a_person_who_may_not_use_the_project_finds_no_page(): void
    {
        $project = $this->project();

        $this->withExceptionHandling();

        $this->app->bind(ProjectPolicy::class, static fn (): object => new #[DecidesForUsers] class
        {
            public function use(Actor $actor, Project $project): bool
            {
                return false;
            }
        });

        $this->get("/projects/{$project->id}/code")->assertNotFound();
    }

    public function test_asking_for_folders_and_files_starts_one_job_for_the_person_who_asks(): void
    {
        $project = $this->project();
        $viewerId = $this->actor()->actorId();

        Queue::fake([ReadProjectFiles::class]);

        $asked = http_build_query([
            'folders' => ['', 'web'],
            'files' => ['web/a.ts'],
        ]);

        $this->get("/projects/{$project->id}/code?{$asked}&read=r1")->assertInertia(
            static fn (AssertableInertia $page) => $page->reloadOnly(
                'isReading',
                static fn (AssertableInertia $reload) => $reload->where('isReading', true),
            ),
        );

        $expected = [ProjectQuestion::folder(''), ProjectQuestion::folder('web'), ProjectQuestion::file('web/a.ts')];

        Queue::assertPushed(ReadProjectFiles::class, 1);

        Queue::assertPushed(
            static fn (ReadProjectFiles $job): bool => $job->place->key() === $project->id
                && $job->viewerId === $viewerId
                && $job->questions == $expected
                && $job->readName->getOrElse('') === 'r1',
        );
    }

    public function test_a_search_starts_one_job_and_giving_it_up_leaves_nothing_wanted(): void
    {
        $project = $this->project();
        $viewerId = $this->actor()->actorId();
        $place = FilesPlace::ofProject($project->id);

        Queue::fake([SearchProjectFiles::class]);

        $asked = http_build_query(['search' => ['handle' => 'abc123', 'query' => 'inv', 'recent' => ['a.ts']]]);

        $this->assertSearching("/projects/{$project->id}/code?{$asked}", true);

        Queue::assertPushed(static fn (SearchProjectFiles $job): bool => $job->handle === 'abc123');

        $searches = $this->app->make(ProjectSearches::class);

        $this->assertSame('inv', $searches->wanted($viewerId, $place, 'abc123')->get()->query);

        $this->assertSearching("/projects/{$project->id}/code?giveUp=1", false);

        $this->assertTrue($searches->wanted($viewerId, $place, 'abc123')->isEmpty());
        Queue::assertPushed(SearchProjectFiles::class, 1);
    }

    /**
     * The queries of the work that look one project up by its id.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function lookupsIn(Closure $work): array
    {
        return array_values(array_filter(
            $this->queriesOn('projects', $work),
            static fn (string $sql): bool => str_contains($sql, 'where "projects"."id" = ?'),
        ));
    }

    private function assertSearching(string $address, bool $isSearching): void
    {
        $this->get($address)->assertInertia(
            static fn (AssertableInertia $page) => $page->reloadOnly(
                'isSearching',
                static fn (AssertableInertia $reload) => $reload->where('isSearching', $isSearching),
            ),
        );
    }

    public function test_a_person_who_tries_again_is_heard_by_the_job(): void
    {
        $project = $this->project();

        Queue::fake([ReadProjectFiles::class]);

        $this->get("/projects/{$project->id}/code?files[]=a.ts&again=1")->assertInertia(
            static fn (AssertableInertia $page) => $page->reloadOnly(
                'isReading',
                static fn (AssertableInertia $reload) => $reload->where('isReading', true),
            ),
        );

        Queue::assertPushed(static fn (ReadProjectFiles $job): bool => $job->fetchesAgain);
    }

    public function test_a_file_too_big_for_a_broadcast_is_fetched_from_what_was_kept(): void
    {
        $project = $this->project();
        $question = ProjectQuestion::file('a.ts');
        $answer = ProjectAnswer::fromReply('{"file":{"type":"text","version":"v1","text":"const a = 1;"}}');

        $this->app->make(KeptAnswers::class)
            ->keep(FilesPlace::ofProject($project->id), $question, CodeAnswerData::answering($question, $answer));

        $this->get("/projects/{$project->id}/code?files[]=a.ts&files[]=b.ts")->assertInertia(
            static fn (AssertableInertia $page) => $page->reloadOnly(
                'answers',
                static fn (AssertableInertia $reload) => $reload
                    ->has('answers', 1)
                    ->where('answers.0.path', 'a.ts')
                    ->where('answers.0.file.text', 'const a = 1;'),
            ),
        );
    }

    public function test_two_big_reads_of_one_file_are_each_kept_for_their_own_fetch(): void
    {
        $project = $this->project();
        $place = FilesPlace::ofProject($project->id);
        $question = ProjectQuestion::file('a.ts');
        $kept = $this->app->make(KeptAnswers::class);

        foreach (['first' => 'const a = 1;', 'second' => 'const a = 2;'] as $read => $text) {
            $reply = ['file' => ['type' => 'text', 'version' => $read, 'text' => $text]];
            $answer = ProjectAnswer::fromReply(json_encode($reply, JSON_THROW_ON_ERROR));

            $kept->keep($place, $question, CodeAnswerData::answering($question, $answer), new Some($read));
        }

        foreach (['first' => 'const a = 1;', 'second' => 'const a = 2;'] as $read => $text) {
            $this->get("/projects/{$project->id}/code?files[]=a.ts&read={$read}")->assertInertia(
                static fn (AssertableInertia $page) => $page->reloadOnly(
                    'answers',
                    static fn (AssertableInertia $reload) => $reload->where('answers.0.file.text', $text),
                ),
            );
        }
    }

    public function test_more_files_than_an_editor_shows_at_once_are_refused(): void
    {
        $project = $this->project();
        $asked = http_build_query([
            'files' => array_map(static fn (int $number): string => "{$number}.ts", range(1, 11)),
        ]);

        Queue::fake([ReadProjectFiles::class]);

        $this->withExceptionHandling()->get("/projects/{$project->id}/code?{$asked}")->assertInvalid('files');

        Queue::assertNotPushed(ReadProjectFiles::class);
    }

    public function test_a_project_that_does_not_exist_is_not_found(): void
    {
        $this->actor();

        $this->withExceptionHandling()->get('/projects/'.Str::lower((string) Str::ulid()).'/code')->assertNotFound();
    }

    public function test_a_file_shows_its_comments_with_their_answers_and_without_the_quoted_lines(): void
    {
        $project = $this->project();
        $person = $this->actor();
        $chat = $this->openInbox('Shop', [$person]);
        $comment = $this->commentOn($project->id, $chat->id, 'a.ts', 3, 'Round this.');

        $this->commentOn($project->id, $chat->id, 'b.ts', 1, 'Another file.');

        $this->post(ReaderActionAddress::of(ReplyToCodeCommentCommand::class, $comment->id), ['text' => 'To cents.']);

        $this->get("/projects/{$project->id}/code/a.ts")->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('comments', 2)
            ->where('comments.0.key', $comment->id)
            ->where('comments.0.text', 'Round this.')
            ->where('comments.0.firstLine', 3)
            ->where('comments.1.text', 'To cents.')
            ->where('comments.1.replyHref', null)
            ->etc());
    }

    public function test_the_comments_of_a_chat_the_viewer_may_not_see_stay_hidden(): void
    {
        $project = $this->project();
        $owner = $this->actor();
        $chat = $this->openInbox('Private', [$owner]);

        $this->commentOn($project->id, $chat->id, 'a.ts', 1, 'Only for me.');

        $this->actor();

        $this->get("/projects/{$project->id}/code/a.ts")->assertInertia(
            static fn (AssertableInertia $page) => $page->has('comments', 0)->etc(),
        );
    }

    public function test_fifty_comments_on_one_file_are_read_with_no_more_queries_than_two(): void
    {
        $project = $this->project();
        $person = $this->actor();
        $chat = $this->openInbox('Shop', [$person]);

        $this->commentOn($project->id, $chat->id, 'a.ts', 1, 'First.');
        $this->commentOn($project->id, $chat->id, 'a.ts', 2, 'Second.');

        $this->get("/projects/{$project->id}/code/a.ts")->assertOk();

        $few = $this->questionsOf(fn () => $this->get("/projects/{$project->id}/code/a.ts")->assertOk());

        foreach (range(3, 50) as $line) {
            $this->commentOn($project->id, $chat->id, 'a.ts', $line, "Line {$line}.");
        }

        $many = $this->questionsOf(fn () => $this->get("/projects/{$project->id}/code/a.ts")->assertOk());

        $this->assertSame(count($few), count($many), implode("\n", $many));
    }
}
