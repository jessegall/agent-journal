<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use App\Deprecated\Models\Support\Attributes\ReadOnlyRelation;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\MockDocker;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

#[OverTheWire]
#[TimeLimit(seconds: 25, reason: 'It waits for a model edit to go quiet and runs the relation traits tool in a child process.')]
final class RelationApiWatcherTest extends TestCase
{
    private const string RUNNER = 'tools/refactor';

    private const string MODEL = 'app/Example/Models/Article.php';

    private const string API = 'app/Example/Models/Concerns/Api';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-relation-api-'.bin2hex(random_bytes(6));
        File::copyDirectory(base_path('tests/Deprecated/Fixtures/RelationApi'), $this->folder);
        File::ensureDirectoryExists("{$this->folder}/tools/refactoring");
        File::ensureDirectoryExists("{$this->folder}/bootstrap/cache");
        File::copy(base_path(self::RUNNER), $this->path(self::RUNNER));
        symlink(base_path('vendor'), $this->path('vendor'));
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));
    }

    public function test_a_model_edit_regenerates_its_relation_api_inside_the_development_app(): void
    {
        $script = base_path('.docker/dev/watch-relation-api.sh');
        $docker = new MockDocker($this->folder);
        $command = ['docker', 'compose', 'exec', '-T', 'app', 'sh', $script];
        $watcher = new Process($command, $this->folder, $docker->environment(), timeout: 20);
        $watcher->start();

        try {
            $previous = $this->path(self::API.'/ArticleRemarksApi.php');
            $model = $this->path(self::MODEL);
            $this->waitFor($watcher, static fn () => is_file($previous) && str_contains(File::get($model), 'use ArticleRelationApi;'));

            $source = File::get($this->path(self::MODEL));
            File::replace($this->path(self::MODEL), str_replace('function remarks()', 'function publishedRemarks()', $source));

            $current = $this->path(self::API.'/ArticlePublishedRemarksApi.php');
            $this->waitFor($watcher, static fn () => is_file($current) && ! is_file($previous));

            $this->assertTrue($docker->wasRequested('compose exec', 'app', $script));
            $this->assertFileExists($current);
            $this->assertFileDoesNotExist($previous);
            $this->assertSame(0, $this->generate('--check')->run());
        } finally {
            $watcher->stop(1);
        }
    }

    public function test_validation_detects_stale_traits_and_write_repairs_them_without_touching_current_files(): void
    {
        $this->generate('--apply')->mustRun();
        $path = $this->path(self::API.'/ArticleRemarksApi.php');
        $expected = File::get($path);
        File::append($path, "\n");

        $this->assertSame(1, $this->generate('--check')->run());
        $this->assertNotSame($expected, File::get($path));

        $this->generate('--apply')->mustRun();
        $this->assertSame($expected, File::get($path));

        touch($path, time() - 60);
        clearstatcache(true, $path);
        $before = filemtime($path);
        $this->generate('--apply')->mustRun();
        clearstatcache(true, $path);

        $this->assertSame($before, filemtime($path));
        $this->markRelationReadOnly();
        $this->generate('--apply')->mustRun();
        $readApi = File::get($path);
        $this->assertStringContainsString('getRemark(', $readApi);
        $this->assertStringNotContainsString('deleteRemark(', $readApi);
    }

    private function markRelationReadOnly(): void
    {
        $path = $this->path(self::MODEL);
        $source = File::get($path);
        $attribute = '#[\\'.ReadOnlyRelation::class.']';
        File::replace($path, str_replace('    public function remarks()', "    {$attribute}\n    public function remarks()", $source));
    }

    private function generate(string $mode): Process
    {
        return new Process([PHP_BINARY, self::RUNNER, 'relation-traits', $mode], $this->folder);
    }

    private function path(string $relative): string
    {
        return "{$this->folder}/{$relative}";
    }

    /** @param callable(): bool $done */
    private function waitFor(Process $watcher, callable $done): void
    {
        $deadline = microtime(true) + 10;

        while (! $done() && $watcher->isRunning() && microtime(true) < $deadline) {
            clearstatcache();
            usleep(100_000);
        }

        $this->assertTrue($watcher->isRunning(), $watcher->getErrorOutput().$watcher->getOutput());
        $this->assertTrue($done(), $watcher->getErrorOutput().$watcher->getOutput());
    }
}
