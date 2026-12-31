<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Pages;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use Domain\Code\Data\CodeAnswerData;
use Domain\Code\Http\Pages\ProjectCodePage;
use Domain\Code\Jobs\ReadProjectFiles;
use Domain\Code\Support\KeptAnswers;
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
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectCodePage::class)]
final class ProjectCodePageTest extends EngineTestCase
{
    use SeedsProjects;

    public function test_it_opens_on_the_whole_screen_with_the_way_back_and_reads_no_file_itself(): void
    {
        $project = $this->project();

        Queue::fake([ReadProjectFiles::class]);

        $this->get("/projects/{$project->id}/code/web/src/a.ts")->assertOk()->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->component('code/Editor')
                ->where('isFullScreen', true)
                ->where('project.id', $project->id)
                ->where('project.name', $project->name)
                ->where('place.address', route('code.project', $project->id))
                ->where('place.backHref', route('projects.show', $project->id))
                ->missing('isReading')
                ->missing('answers')
                ->etc(),
        );

        Queue::assertNotPushed(ReadProjectFiles::class);
    }

    public function test_a_person_who_may_not_use_the_project_finds_no_page(): void
    {
        $project = $this->project();

        $this->withExceptionHandling();

        $this->app->bind(ProjectPolicy::class, static fn (): object => new #[DecidesForUsers] class()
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

        $asked = http_build_query(['folders' => ['', 'web'], 'files' => ['web/a.ts']]);

        $this->get("/projects/{$project->id}/code?{$asked}")->assertInertia(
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
                && $job->questions == $expected,
        );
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

    public function test_more_files_than_an_editor_shows_at_once_are_refused(): void
    {
        $project = $this->project();
        $asked = http_build_query(['files' => array_map(static fn (int $number): string => "{$number}.ts", range(1, 11))]);

        Queue::fake([ReadProjectFiles::class]);

        $this->withExceptionHandling()->get("/projects/{$project->id}/code?{$asked}")->assertInvalid('files');

        Queue::assertNotPushed(ReadProjectFiles::class);
    }

    public function test_a_project_that_does_not_exist_is_not_found(): void
    {
        $this->actor();

        $this->withExceptionHandling()->get('/projects/'.Str::lower((string) Str::ulid()).'/code')->assertNotFound();
    }
}
