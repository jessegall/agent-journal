<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Resolvers;

use App\Deprecated\Bus\Resolver\LoadUsageLog;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Facades\File;
use PhpOption\None;
use PhpOption\Some;
use Tests\Fixtures\Resolvers\AgentPick;
use Tests\Fixtures\Resolvers\LoadedAgentReader;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Each run writes whether a relationship a class loads through #[Load] was read once its record was read; a record
 * never read writes nothing, and a log that is off writes nothing.
 */
#[TestsMachinery(LoadUsageLog::class)]
final class LoadUsageLogTest extends TestCase
{
    use RefreshHookDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main');
        $this->folder = 'storage/framework/testing/load-usage-log-test';
        File::deleteDirectory(base_path($this->folder));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path($this->folder));

        parent::tearDown();
    }

    public function test_a_read_and_an_unread_load_are_written_as_such(): void
    {
        $read = $this->readers();
        $unread = $this->readers();
        new LoadedAgentReader(...$read)->restartCount();
        new LoadedAgentReader(...$unread)->areRestartsLoaded();
        $log = new LoadUsageLog($this->files(), Some::create($this->folder));

        $log->record(LoadedAgentReader::class, $read);
        $log->record(LoadedAgentReader::class, $unread);

        $this->assertSame([$this->line('read'), $this->line('unread')], $this->writtenLines());
    }

    public function test_a_record_never_read_and_a_log_that_is_off_write_nothing(): void
    {
        $neverRead = $this->readers();
        $loaded = $this->readers();
        new LoadedAgentReader(...$loaded)->areRestartsLoaded();

        new LoadUsageLog($this->files(), Some::create($this->folder))->record(LoadedAgentReader::class, $neverRead);
        new LoadUsageLog($this->files(), None::create())->record(LoadedAgentReader::class, $loaded);

        $this->assertSame([], $this->writtenLines());
    }

    /**
     * @return array<string, Resolver<mixed>>
     */
    private function readers(): array
    {
        $agentId = $this->journal->agentCalled('Main')->id;
        $entry = ResolverContext::of(['command' => new AgentPick($agentId)]);

        return ResolverFactory::readersFor(LoadedAgentReader::class, $entry);
    }

    private function files(): FileService
    {
        return $this->app->make(FileService::class);
    }

    private function line(string $usage): string
    {
        return implode("\t", [LoadedAgentReader::class, 'agent', 'restarts', $usage]);
    }

    /**
     * @return list<string>
     */
    private function writtenLines(): array
    {
        $lines = [];

        foreach (File::glob(base_path($this->folder).'/*.txt') as $file) {
            $lines = [...$lines, ...file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)];
        }

        return $lines;
    }
}
