<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\ScriptRegistry;
use Domain\Scripts\Commands\CompileScript\CompileScriptCommand;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Dtos\ScriptVocabulary;
use Domain\Scripts\Models\Script;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\Option;

/**
 * Compiles again, as its writer, each script whose words the journal no longer or again holds, or that was saved before
 * scripts compiled; a script whose words did not change is left alone.
 */
final class CompileScriptsAgain implements ShouldQueue
{
    use Queueable;

    /**
     * Compiles the scripts whose words changed.
     */
    public function handle(
        ScriptRegistry $registry,
        CommandBus $commands,
        CurrentActor $current,
        ActorResolver $actors,
    ): void {
        $vocabulary = ScriptVocabulary::of($registry);
        $scripts = Script::query()->newestFirst()->get();
        $changed = $scripts->filter(static fn (Script $script): bool => self::hasChanged($script, $vocabulary));

        foreach ($changed as $script) {
            $writer = $actors->actorOf($script->actor_id);
            $command = new CompileScriptCommand($script->id, self::typeOf($registry, $writer));

            $current->actingAs($script->actor_id, static fn (): mixed => $commands->dispatch($command));
        }
    }

    /**
     * Whether the words the script misses differ from those it keeps, or its newest version has no compiled script.
     */
    private static function hasChanged(Script $script, ScriptVocabulary $vocabulary): bool
    {
        $compiled = $script->firstNewestRevision()->flatMap(static fn ($revision): Option => $revision->compiled);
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

        return Option::fromValue($recipient)->map(static fn (ScriptRecipient $found): string => $found::key());
    }
}
