<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Domains\QueryLimit;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Support\KnownProjectFolders;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(KnownProjectFolders::class)]
final class KnownProjectFoldersTest extends EngineTestCase
{
    use SeedsTransfers;

    public function test_a_linked_folder_and_the_folders_in_a_container_are_projects(): void
    {
        $this->actor();

        $containerFolders = ['/projects/current', '/projects/worktrees/*'];
        $folders = $this->app->make(KnownProjectFolders::class);

        $this->assertSame($containerFolders, $folders->folders());

        $project = $this->readyProject();

        $this->linkProject($project);

        $linked = $project->fresh()->linkedFolder()->get();

        $this->assertSame([...$containerFolders, $linked], $folders->folders());
    }

    public function test_a_journal_with_hundreds_of_projects_reads_only_the_linked_ones(): void
    {
        $this->actor();

        $this->fillProjects(QueryLimit::MOST_RECORDS);

        $folders = $this->app->make(KnownProjectFolders::class)->folders();

        $this->assertSame(['/projects/current', '/projects/worktrees/*'], $folders);
    }

    /**
     * Makes a project and that many copies of it.
     */
    #[WritesRecords('more projects than a test has time to make one by one')]
    private function fillProjects(int $count): void
    {
        $id = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')))->id;
        $project = (array) DB::table('projects')->where('id', $id)->sole();

        DB::table('projects')->insert(array_map(static fn (int $number): array => [
            ...$project,
            'id' => strtolower((string) Str::ulid()),
            'number' => $project['number'] + $number,
            'short_name' => "x{$number}",
        ], range(1, $count)));
    }
}
