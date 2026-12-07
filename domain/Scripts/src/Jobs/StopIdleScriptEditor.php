<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Domain\Scripts\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorBindingResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

final class StopIdleScriptEditor implements ShouldQueueAfterCommit
{
    private const int MOST_BINDINGS = 40;

    use Queueable;

    public function __construct(public readonly string $binding, public readonly int $generation) {}

    public function handle(JournalCommandDispatcher $journal): void
    {
        $journal->runAsJournal(
            CommandEntry::DriverWorker,
            'idle script editor',
            new StopIdleScriptEditorCommand($this->binding, $this->generation),
        );
    }

    public static function recoverMissed(ServerClock $clock, Dispatcher $jobs): void
    {
        $now = $clock->now();

        $due = ScriptEditorBindingResolver::withScope(fn (JournalBuilder $query) => self::dueBy($query, $now))
            ->many()
            ->resolve();

        foreach ($due as $binding) {
            $jobs->dispatch(new self($binding->id, $binding->generation));
        }
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     */
    private static function dueBy(JournalBuilder $query, CarbonImmutable $now): void
    {
        $query->acrossActors()->current()->running()->dueAt($now)->oldestDueFirst()->limit(self::MOST_BINDINGS);
    }
}
