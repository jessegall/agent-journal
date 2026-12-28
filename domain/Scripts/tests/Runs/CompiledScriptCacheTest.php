<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Runs;

use App\Engine\Options\None;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Nodes\SendNode;
use Domain\Scripts\Runs\CachedBlock;
use Domain\Scripts\Runs\CompiledScriptCache;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(CompiledScriptCache::class)]
final class CompiledScriptCacheTest extends EngineTestCase
{
    private const string TRIGGER = 'Journal.Agents.Hooks.StopRequested';

    private const string FIRST_TEXT = 'first';

    private const string SECOND_TEXT = 'second';

    public function test_a_loaded_cache_reads_nothing_when_a_trigger_comes_again(): void
    {
        $this->actor();

        $this->createScript('One', self::FIRST_TEXT);

        $cache = $this->domain(CompiledScriptCache::class);

        $cache->blocksOf(self::TRIGGER);

        DB::enableQueryLog();

        $blocks = $cache->blocksOf(self::TRIGGER);

        $this->assertSame([], DB::getQueryLog());
        $this->assertSame([self::FIRST_TEXT], $this->textsOf($blocks));
    }

    public function test_a_save_in_another_process_is_seen_when_a_trigger_comes(): void
    {
        $this->actor();

        $secondProcess = new CompiledScriptCache(
            $this->domain(Repository::class),
            $this->app,
            $this->app->make(ConnectionInterface::class),
        );

        $this->assertSame([], $secondProcess->blocksOf(self::TRIGGER));

        $this->createScript('One', self::FIRST_TEXT);

        $this->assertSame([self::FIRST_TEXT], $this->textsOf($secondProcess->blocksOf(self::TRIGGER)));
    }

    #[WritesRecords('a script another process deleted while this one was in a transaction')]
    public function test_what_was_loaded_within_a_transaction_is_read_once_more_after_it(): void
    {
        $this->actor();

        $scriptId = $this->createScript('One', self::FIRST_TEXT);
        $cache = $this->domain(CompiledScriptCache::class);

        DB::transaction(fn (): array => $cache->blocksOf(self::TRIGGER));

        Script::query()->whereKey($scriptId)->toBase()->delete();

        $this->assertSame([], $cache->blocksOf(self::TRIGGER));
    }

    public function test_only_the_changed_script_is_read_again(): void
    {
        $this->actor();

        $kept = $this->createScript('Kept', self::FIRST_TEXT);
        $scriptId = $this->createScript('Changed', self::FIRST_TEXT);
        $cache = $this->domain(CompiledScriptCache::class);
        $before = $cache->blocksOf(self::TRIGGER);

        $this->dispatch(
            new UpdateScriptCommand(
                $scriptId,
                None::create(),
                UpdateScriptData::new(source: self::sourceOf(self::SECOND_TEXT)),
            ),
        );

        $after = $cache->blocksOf(self::TRIGGER);

        $this->assertSame([self::SECOND_TEXT, self::FIRST_TEXT], $this->textsOf($after));
        $this->assertSame($before[1]->block, $after[1]->block);
        $this->assertSame(self::FIRST_TEXT, $this->textsOf($before)[0]);
        $this->assertNotSame('', $kept);
    }

    public function test_a_renamed_script_shows_its_new_name_at_once(): void
    {
        $this->actor();

        $scriptId = $this->createScript('One', self::FIRST_TEXT);
        $cache = $this->domain(CompiledScriptCache::class);

        $cache->blocksOf(self::TRIGGER);

        $this->dispatch(new UpdateScriptCommand($scriptId, None::create(), UpdateScriptData::new(name: 'Renamed')));

        $this->assertSame('Renamed', $cache->blocksOf(self::TRIGGER)[0]->scriptName);
    }

    public function test_the_newest_and_the_approved_versions_are_each_read_for_all_scripts_at_once(): void
    {
        $this->actor();

        $this->createScript('One', self::FIRST_TEXT);
        $this->createScript('Two', self::SECOND_TEXT);
        $this->createScript('Three', self::FIRST_TEXT);

        DB::enableQueryLog();

        $this->domain(CompiledScriptCache::class)->blocksOf(self::TRIGGER);

        $revisionReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'script_revisions'),
        );

        $this->assertCount(2, $revisionReads);
    }

    public function test_a_deleted_script_no_longer_runs(): void
    {
        $this->actor();

        $scriptId = $this->createScript('Gone', self::FIRST_TEXT);
        $cache = $this->domain(CompiledScriptCache::class);

        $cache->blocksOf(self::TRIGGER);

        $this->dispatch(new DeleteScriptCommand($scriptId));

        $this->assertSame([], $cache->blocksOf(self::TRIGGER));
    }

    /**
     * Saves a script whose agents read the text when they stop, and gives its id.
     */
    private function createScript(string $name, string $text): string
    {
        return $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: $name, source: self::sourceOf($text))),
        )->id;
    }

    /**
     * A script whose agents read the text when they stop.
     */
    private static function sourceOf(string $text): string
    {
        return "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  SEND \"{$text}\"\nEND\n";
    }

    /**
     * The text the SEND of each block gives.
     *
     * @param  list<CachedBlock>  $blocks
     * @return list<string>
     */
    private function textsOf(array $blocks): array
    {
        return array_map(static fn (CachedBlock $cached): mixed => self::sendOf($cached)->value->value, $blocks);
    }

    /**
     * The SEND the block begins with.
     */
    private static function sendOf(CachedBlock $cached): SendNode
    {
        $send = $cached->block->children[0];

        self::assertInstanceOf(SendNode::class, $send);

        return $send;
    }
}
