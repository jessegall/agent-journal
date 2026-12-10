<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Domain\Scripts\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\DueScriptEditorResolver;
use Domain\Scripts\Resources\ScriptEditorBindingResource;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * @deprecated
 */
final class StopIdleScriptEditor implements ShouldQueueAfterCommit
{
    private const int MOST_BINDINGS = 40;

    use Queueable;

    public function __construct(
        public readonly string $agentId,
        public readonly string $bindingId,
        public readonly int $generation,
    ) {}

    public static function forBinding(ScriptEditorBindingResource $binding): self
    {
        return new self($binding->actorId, $binding->id, $binding->generation);
    }

    public function handle(JournalCommandDispatcher $journal): void
    {
        $journal->run('idle script editor', new StopIdleScriptEditorCommand($this->agentId, $this->bindingId, $this->generation));
    }

    public static function recoverMissed(ServerClock $clock, Dispatcher $jobs): void
    {
        $now = $clock->now();

        $agents = DueScriptEditorResolver::byDeadline($now, self::MOST_BINDINGS)->resolve();

        foreach ($agents as $agent) {
            $binding = $agent->currentScriptEditorBinding;

            if (self::hasEditorBinding($binding)) {
                $jobs->dispatch(self::forBinding($binding->asResource()));
            }
        }
    }

    /** @phpstan-assert-if-true ScriptEditorBinding $binding */
    private static function hasEditorBinding(JournalModel|null $binding = null): bool
    {
        return $binding instanceof ScriptEditorBinding;
    }
}
