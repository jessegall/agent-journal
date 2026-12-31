<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\MountSource;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Support\CheckoutGitRunner;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The runner with the real scripts on real repositories: one the journal keeps gets its first commit when it has none.
 */
#[TestSubject(CheckoutGitRunner::class)]
final class CheckoutGitRunnerTest extends EngineTestCase
{
    private const string AGENT = 'agent';

    private const string BRANCH = 'journal/1/agent';

    private string $root;

    private RunsCheckoutScripts $containers;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/first-commit-'.Str::random(8);
        $this->containers = new RunsCheckoutScripts($this->root);

        $this->app->instance(ShortLivedContainerRunner::class, $this->containers);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    #[TestWith(['newestOf'])]
    #[TestWith(['forward'])]
    public function test_a_kept_folder_without_git_gets_a_first_commit_and_its_files_stay_loose(string $read): void
    {
        $folder = $this->containers->folderOf('atlas-volume');

        File::put("{$folder}/notes.md", 'loose');

        $start = $this->git()->{$read}(GitFolder::keptIn('atlas-volume'), self::AGENT);

        $this->assertSame([$start->commit->get()], $this->commitsIn($folder));
        $this->assertSame('main', $start->branch->get());
        $this->assertSame("?? notes.md\n", $this->statusOf($folder));
    }

    public function test_a_kept_repository_without_a_commit_gets_an_empty_one_beside_its_staged_files(): void
    {
        $folder = $this->containers->folderOf('atlas-volume');

        File::put("{$folder}/notes.md", 'staged');

        Process::path($folder)->run(['git', 'init', '-q', '-b', 'trunk'])->throw();
        Process::path($folder)->run(['git', 'add', 'notes.md'])->throw();

        $start = $this->git()->newestOf(GitFolder::keptIn('atlas-volume'), self::AGENT);

        $this->assertSame([$start->commit->get()], $this->commitsIn($folder));
        $this->assertSame('trunk', $start->branch->get());
        $this->assertSame("A  notes.md\n", $this->statusOf($folder));
    }

    public function test_a_repository_with_a_commit_gets_no_other_and_starts_no_container_for_one(): void
    {
        $folder = $this->containers->folderOf('atlas-volume');
        $this->git()->newestOf(GitFolder::keptIn('atlas-volume'), self::AGENT);
        $commits = $this->commitsIn($folder);

        $this->containers->runs = [];

        $this->git()->newestOf(GitFolder::keptIn('atlas-volume'), self::AGENT);

        $this->assertSame($commits, $this->commitsIn($folder));
        $this->assertSame(['checkout read', 'checkout newest'], $this->containers->runs);
    }

    public function test_a_copy_of_a_kept_folder_without_git_starts_from_its_first_commit(): void
    {
        $folder = $this->containers->folderOf('atlas-volume');

        File::put("{$folder}/notes.md", 'loose');

        $start = $this->git()->copy(GitFolder::keptIn('atlas-volume'), 'copy-volume', self::BRANCH, []);

        $this->assertSame($this->commitsIn($folder), [$start->commit->get()]);
        $this->assertSame(self::BRANCH, $start->branch->get());
        $this->assertFileDoesNotExist($this->containers->folderOf('copy-volume').'/notes.md');
        $this->assertSame(['checkout copy', 'transfer clone', 'checkout copy'], $this->containers->runs);
    }

    public function test_a_folder_of_the_user_without_a_commit_is_refused_and_left_as_it_is(): void
    {
        $folder = $this->containers->folderOf('/home/user/atlas');

        Process::path($folder)->run(['git', 'init', '-q'])->throw();

        $source = GitFolder::plain(MountSource::of('/home/user/atlas'));

        try {
            $this->git()->copy($source, 'copy-volume', self::BRANCH, []);
            $this->fail('A folder of the user got a copy without a commit.');
        } catch (ProjectRefused $refusal) {
            $this->assertSame(ProjectRefused::emptyRepository()->getMessage(), $refusal->getMessage());
        }

        $this->assertSame([], $this->commitsIn($folder));
    }

    public function test_a_repository_has_the_commits_it_holds_and_no_other(): void
    {
        $folder = $this->containers->folderOf('atlas-volume');
        $head = $this->git()->newestOf(GitFolder::keptIn('atlas-volume'), self::AGENT)->commit->get();
        $kept = GitFolder::keptIn('atlas-volume');

        $this->git()->requireCommit($kept, substr($head, 0, 7), 'atlas');

        $this->assertThrows(
            fn () => $this->git()->requireCommit($kept, str_repeat('c', 40), 'atlas'),
            ProjectRefused::class,
            __('projects.refused.commit_not_found', ['commit' => 'ccccccc', 'project' => 'atlas']),
        );
        $this->assertSame([$head], $this->commitsIn($folder));
    }

    private function git(): CheckoutGitRunner
    {
        return $this->app->make(CheckoutGitRunner::class);
    }

    /**
     * Every commit any branch of the repository in the folder has.
     *
     * @param  string  $folder
     * @return list<string>
     */
    private function commitsIn(string $folder): array
    {
        $printed = Process::path($folder)->run(['git', 'rev-list', '--all'])->throw()->output();

        return preg_split('/\R/', $printed, flags: PREG_SPLIT_NO_EMPTY);
    }

    /**
     * The files of the folder that are in no commit.
     */
    private function statusOf(string $folder): string
    {
        return Process::path($folder)->run(['git', 'status', '--porcelain'])->throw()->output();
    }
}
