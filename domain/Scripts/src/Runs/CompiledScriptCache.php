<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Dto\ScriptVocabulary;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRevision;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Connection;

/**
 * The newest version of every saved script whose words the journal holds, compiled, kept in the memory of one process.
 * It holds only versions, which never change, and loads again only when the shared number of changes to scripts went
 * up.
 */
#[Singleton]
final class CompiledScriptCache
{
    /**
     * The key of the shared number that goes up after every change to a script.
     */
    public const string VERSION_KEY = 'scripts.compiled_version';

    /**
     * The key that stands for a while after the number went up.
     */
    public const string RAISED_KEY = 'scripts.compiled_version_raised';

    /**
     * For how many seconds a transaction may still run that began before the number went up.
     */
    public const int RAISED_SECONDS = 120;

    /**
     * The shared number the scripts were loaded at; none before the first load.
     *
     * @var Option<int>
     */
    private Option $loadedVersion;

    /**
     * The loaded scripts by the id of their version, the newest script first.
     *
     * @var array<string, CachedScript>
     */
    private array $scripts = [];

    /**
     * Whether the scripts were loaded within a transaction, which may not see what others changed meanwhile: they are read
     * once more after it.
     */
    private bool $isUnsure = false;

    public function __construct(
        private readonly Repository $cache,
        private readonly Container $container,
        private readonly Connection $database,
    ) {
        $this->loadedVersion = None::create();
    }

    /**
     * The blocks of every saved script that run for the trigger, the newest script first.
     *
     * @param  string  $trigger
     * @return list<CachedBlock>
     */
    public function blocksOf(string $trigger): array
    {
        $this->loadChanges();

        $scripts = array_values($this->scripts);
        $blocks = array_map(static fn (CachedScript $script): array => $script->blocksOf($trigger), $scripts);

        return array_merge(...$blocks);
    }

    /**
     * Loads the versions it lacks and lets go of those that no longer run, when the shared number went up.
     */
    private function loadChanges(): void
    {
        $version = (int) $this->cache->get(self::VERSION_KEY, 0);
        $isCurrent = $this->loadedVersion->filter(static fn (int $loaded): bool => $loaded === $version)->isDefined();

        if ($isCurrent && ! $this->isUnsure) {
            return;
        }

        // A transaction that began before the last change does not see it, so one from around that time loads once more
        // after it; one that is undone may have seen changes of its own. Without a transaction both are called at once, so
        // they come before what the load says itself.
        if ($this->cache->has(self::RAISED_KEY)) {
            $this->database->afterCommit($this->doubt(...));
        }

        $this->database->afterRollBack($this->doubt(...));

        $this->isUnsure = false;

        $scripts = [];
        // The registry belongs to the request: its triggers hold the actor and bus of the request that made them.
        $vocabulary = ScriptVocabulary::of($this->container->make(ScriptRegistry::class));

        $saved = Script::query()->with(['newestRevision', 'approvedRevision'])->newestFirst();

        foreach ($saved->inParts() as $script) {
            foreach ($script->runningRevision() as $revision) {
                $revisionId = $revision->id;
                $cached = $this->heldOrLoaded($script, $revision);

                $runnable = $cached->filter(
                    static fn (CachedScript $found): bool => $vocabulary->isComplete($found->compiled->uses),
                );

                foreach ($runnable as $found) {
                    $scripts[$revisionId] = $found;
                }
            }
        }

        $this->scripts = $scripts;
        $this->loadedVersion = new Some($version);
    }

    /**
     * Has the scripts read once more when they are needed next.
     */
    private function doubt(): void
    {
        $this->isUnsure = true;
    }

    /**
     * The version held already while the script keeps its name, its binding and its approval, or else the one read now;
     * none when it was saved before scripts compiled.
     *
     * @param  Script  $script
     * @param  ScriptRevision  $revision
     * @return Option<CachedScript>
     */
    private function heldOrLoaded(Script $script, ScriptRevision $revision): Option
    {
        $binding = $script->binding()->map(static fn (RecordReference $record): string => $record->toText());
        $onlyActorId = Option::when(! $revision->isApproved(), $revision->actor_id);
        $held = Option::fromValue($this->scripts[$revision->id] ?? null);

        $current = $held->filter(
            static fn (
                CachedScript $found,
            ): bool => $found->name === $script->name
                && $found->binding->isSameAs($binding)
                && $found->onlyActorId->isSameAs($onlyActorId),
        );

        if ($current->isDefined()) {
            return $current;
        }

        return $revision->compiled->map(static fn (CompiledScriptData $found): CachedScript => new CachedScript(
            $script->id,
            $script->name,
            $revision->id,
            $script->actor_id,
            $found,
            $binding,
            $onlyActorId,
        ));
    }
}
