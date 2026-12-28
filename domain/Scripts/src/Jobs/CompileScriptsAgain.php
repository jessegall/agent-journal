<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\Option;
use Domain\Scripts\Commands\CompileScript\CompileScriptCommand;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Dto\ScriptVocabulary;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Models\Script;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;

/**
 * Once the words the journal holds changed, compiles again, as its writer, each script whose words it no longer or again
 * holds, or that was saved before scripts compiled; while the words stay the same it reads no script.
 */
#[RunEvery(1)]
final class CompileScriptsAgain implements ShouldQueue
{
    use Queueable;

    /**
     * The fingerprint of the words the scripts were last compiled against.
     */
    private const string DIGEST_KEY = 'scripts.vocabulary_digest';

    /**
     * Compiles the scripts whose words changed.
     */
    public function handle(
        ScriptRegistry $registry,
        CommandBus $commands,
        CurrentActor $current,
        ActorResolver $actors,
        Repository $cache,
    ): void {
        $vocabulary = ScriptVocabulary::of($registry);
        $digest = $vocabulary->digest();

        if (self::isCompiledFor($cache, $digest)) {
            return;
        }

        foreach (self::changedScripts($vocabulary) as $script) {
            $command = self::commandFor($script, $registry, $actors);

            $current->actingAs($script->actor_id, static fn (): mixed => $commands->dispatch($command));
        }

        $cache->forever(self::DIGEST_KEY, $digest);
    }

    /**
     * Whether the words the script misses differ from those it keeps, or its newest version has no compiled script.
     */
    private static function hasChanged(Script $script, ScriptVocabulary $vocabulary): bool
    {
        $newest = Option::fromValue($script->newestRevision);
        $compiled = $newest->flatMap(static fn ($revision): Option => $revision->compiled);
        $missing = $compiled->map(static fn (CompiledScriptData $found): array => $vocabulary->missingOf($found->uses));

        return $missing->map(static fn (array $found): bool => $found !== $script->missing)->getOrElse(true);
    }

    /**
     * The key of the type of the actor, such as Agent; none for a type no domain adds.
     *
     * @param  ScriptRegistry  $registry
     * @param  Actor  $actor
     * @return Option<string>
     */
    private static function typeOf(ScriptRegistry $registry, Actor $actor): Option
    {
        $recipient = array_find(
            $registry->recipients(),
            static fn (ScriptRecipient $found): bool => $found->includes($actor),
        );

        return Option::fromValue($recipient)
            ->map(static fn (ScriptRecipient $found): string => ActorKey::of($found)->key);
    }

    /**
     * Whether every script was last compiled for the vocabulary of this digest.
     */
    private static function isCompiledFor(Repository $cache, string $digest): bool
    {
        return $cache->get(self::DIGEST_KEY) === $digest;
    }

    /**
     * The scripts whose newest compilation was made for another vocabulary, newest first.
     *
     * @param  ScriptVocabulary  $vocabulary
     * @return Collection<int, Script>
     */
    private static function changedScripts(ScriptVocabulary $vocabulary): Collection
    {
        return Script::query()->with('newestRevision')->newestFirst()->inParts()
            ->filter(self::hasChanged(?, $vocabulary))
            ->collect();
    }

    /**
     * The command that compiles the script again with the types its writer may use.
     */
    private static function commandFor(
        Script $script,
        ScriptRegistry $registry,
        ActorResolver $actors,
    ): CompileScriptCommand {
        $writer = $actors->actorOf($script->actor_id);

        return new CompileScriptCommand($script->id, self::typeOf($registry, $writer));
    }
}
