<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use App\Models\Support\Attributes\ReadOnlyRelation;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockDocker;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

#[OverTheWire]
#[TimeLimit(seconds: 25, reason: 'It waits for a model edit to go quiet and runs the generator in a child process.')]
final class RelationApiWatcherTest extends TestCase
{
    private const string GENERATOR = 'tools/refactoring/relation-traits.php';

    private const string MODEL = 'app/Example/Models/Article.php';

    private const string API = 'app/Example/Models/Concerns/Api';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-relation-api-'.bin2hex(random_bytes(6));
        File::copyDirectory(base_path('tests/Fixtures/RelationApi'), $this->folder);
        File::ensureDirectoryExists("{$this->folder}/tools/refactoring");
        File::ensureDirectoryExists("{$this->folder}/bootstrap/cache");
        File::copy(base_path(self::GENERATOR), $this->path(self::GENERATOR));
        $names = 'tools/refactoring/relation-names.php';
        File::copy(base_path($names), $this->path($names));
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
        $this->generate('--write')->mustRun();
        $path = $this->path(self::API.'/ArticleRemarksApi.php');
        $expected = File::get($path);
        File::append($path, "\n");

        $this->assertSame(1, $this->generate('--check')->run());
        $this->assertNotSame($expected, File::get($path));

        $this->generate('--write')->mustRun();
        $this->assertSame($expected, File::get($path));

        touch($path, time() - 60);
        clearstatcache(true, $path);
        $before = filemtime($path);
        $this->generate('--write')->mustRun();
        clearstatcache(true, $path);

        $this->assertSame($before, filemtime($path));
        $this->markRelationReadOnly();
        $this->generate('--write')->mustRun();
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
        return new Process([PHP_BINARY, self::GENERATOR, $mode], $this->folder);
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
