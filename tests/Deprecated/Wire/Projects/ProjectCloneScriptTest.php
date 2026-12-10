<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Projects;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\TestCase;

/**
 * The project manager's clone script (.docker/project-manager/clone.php) run for real against a local repository: it
 * clones into the empty export with its origin set to the address the journal names, leaves no stage behind, and
 * refuses an export that holds anything or a clone that fails, writing nothing.
 */
#[OverTheWire]
final class ProjectCloneScriptTest extends TestCase
{
    private const string ORIGIN = 'https://github.com/octo-owner/shop.git';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = (string) tempnam(sys_get_temp_dir(), 'project-clone');
        File::delete($this->folder);
        File::ensureDirectoryExists("{$this->folder}/export");
        $this->folder = (string) realpath($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_repository_is_cloned_into_the_empty_export_with_its_origin_named(): void
    {
        $commit = $this->repository();

        $receipt = $this->cloneFrom("{$this->folder}/source");

        $this->assertSame(['op-1', $commit, null], [$receipt['operationId'], $receipt['commit'], $receipt['diagnostic']]);
        $this->assertSame('shop', File::get("{$this->folder}/export/README.md"));
        $this->assertSame(self::ORIGIN, $this->gitIn('export', 'remote', 'get-url', 'origin'));
        $this->assertFalse(File::exists("{$this->folder}/export/.journal-clone"));
    }

    public function test_an_export_that_holds_anything_is_refused_and_kept_as_it_is(): void
    {
        $this->repository();
        File::put("{$this->folder}/export/notes.txt", 'mine');

        $receipt = $this->cloneFrom("{$this->folder}/source");

        $this->assertSame([null, 'export_not_empty'], [$receipt['commit'], $receipt['diagnostic']]);
        $this->assertSame(['notes.txt'], array_values(array_diff((array) scandir("{$this->folder}/export"), ['.', '..'])));
    }

    public function test_a_clone_that_fails_leaves_the_export_empty(): void
    {
        $receipt = $this->cloneFrom("{$this->folder}/missing");

        $this->assertSame([null, 'clone_failed'], [$receipt['commit'], $receipt['diagnostic']]);
        $this->assertSame([], array_values(array_diff((array) scandir("{$this->folder}/export"), ['.', '..'])));
    }

    /**
     * A repository with one commit, as the clone reads it.
     */
    private function repository(): string
    {
        File::ensureDirectoryExists("{$this->folder}/source");
        File::put("{$this->folder}/source/README.md", 'shop');
        $this->gitIn('source', 'init', '--quiet');
        $this->gitIn('source', 'add', 'README.md');
        $this->gitIn('source', '-c', 'user.email=owner@example.com', '-c', 'user.name=Owner', 'commit', '--quiet', '-m', 'first');

        return $this->gitIn('source', 'rev-parse', 'HEAD');
    }

    /**
     * @return array{operationId: string, commit: string|null, diagnostic: string|null}
     */
    private function cloneFrom(string $url): array
    {
        $process = new Process(['php', base_path('.docker/project-manager/clone.php'), 'op-1'], base_path(), [
            'EXPORT_ROOT' => "{$this->folder}/export",
            'CLONE_URL' => $url,
            'CLONE_AUTHORIZATION' => 'Authorization: Bearer one-clone-credential',
            'ORIGIN_URL' => self::ORIGIN,
        ]);
        $process->run();
        preg_match('/RECEIPT (\{.*\})/', $process->getOutput(), $line);

        return json_decode($line[1] ?? '{}', true, flags: JSON_THROW_ON_ERROR);
    }

    private function gitIn(string $folder, string ...$arguments): string
    {
        $process = new Process(['git', '-c', 'safe.directory=*', '-C', "{$this->folder}/{$folder}", ...$arguments]);
        $process->mustRun();

        return trim($process->getOutput());
    }
}
