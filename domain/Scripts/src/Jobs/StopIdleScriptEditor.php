<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Support\Time\Contracts\ServerClock;
use Domain\Scripts\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\DueScriptEditorResolver;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

final class StopIdleScriptEditor implements ShouldQueueAfterCommit
{
    private const int MOST_BINDINGS = 40;

    use Queueable;

    public function __construct(
        public readonly string $agentId,
        public readonly string $bindingId,
        public readonly int $generation,
    ) {}

    public static function forBinding(ScriptEditorBinding $binding): self
    {
        return new self($binding->actor_id, $binding->id, $binding->generation);
    }

    public function handle(JournalCommandDispatcher $journal): void
    {
        $journal->runAsJournal(
            CommandEntry::DriverWorker,
            'idle script editor',
            new StopIdleScriptEditorCommand($this->agentId, $this->bindingId, $this->generation),
        );
    }

    public static function recoverMissed(ServerClock $clock, Dispatcher $jobs): void
    {
        $now = $clock->now();

        $agents = DueScriptEditorResolver::byDeadline($now, self::MOST_BINDINGS)->resolve();

        foreach ($agents as $agent) {
            $binding = $agent->currentScriptEditorBinding;

            if (self::hasEditorBinding($binding)) {
                $jobs->dispatch(self::forBinding($binding));
            }
        }
    }

    /** @phpstan-assert-if-true \Domain\Scripts\Models\ScriptEditorBinding $binding */
    private static function hasEditorBinding(\App\Support\Eloquent\JournalModel|null $binding = null): bool
    {
        return $binding instanceof ScriptEditorBinding;
    }
}
