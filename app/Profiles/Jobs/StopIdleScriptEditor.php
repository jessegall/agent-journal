<?php

declare(strict_types=1);

namespace App\Profiles\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Profiles\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Time\Contracts\ServerClock;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

final class StopIdleScriptEditor implements ShouldQueueAfterCommit
{
    private const int DUE_EDITOR_LIMIT = 40;

    use Queueable;

    public function __construct(
        public readonly string $agentId,
        public readonly string $bindingId,
        public readonly int $generation,
    ) {}

    public static function forBinding(ScriptEditorBinding $binding): self
    {
        return new self($binding->agent_id, $binding->id, $binding->generation)->delay($binding->due_at);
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

        $agents = AgentResolver::dueScriptEditors($now, self::DUE_EDITOR_LIMIT)->many()->resolve();

        foreach ($agents as $agent) {
            $binding = $agent->currentScriptEditorBinding;

            if ($binding === null) {
                continue;
            }

            $jobs->dispatch(new self($agent->id, $binding->id, $binding->generation));
        }
    }
}
