<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Contracts\TerminalProcessReports;
use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Contracts\ShellSegmentWriter;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Domain\Plugins\Contracts\LinkedFolderShell;
use Domain\Plugins\Dto\LinkedFolderScript;
use Domain\Plugins\PluginsDomain;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Runs a command for a linked folder in a terminal that is connected on its machine.
 */
#[RequiresOptionalDomain(PluginsDomain::class)]
final readonly class TerminalFolderShell implements LinkedFolderShell
{
    public function __construct(
        private ShellSegmentWriter $segments,
        private ShellSegmentReader $reader,
        private TerminalProcessQueue $processes,
        private TerminalProcessReports $reports,
    ) {}

    /**
     * {@inheritDoc}
     *
     * One terminal runs it: that of the chat a user started in the folder itself that signed last.
     */
    #[Override]
    public function run(string $projectId, LinkedFolderScript $script): bool
    {
        $chats = TerminalChat::query()->forProject($projectId)->inLinkedFolder()->withTerminalWindow()->connected();

        return $this->runIn($chats->signedAfter(now()), $script);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runFor(string $actorId, LinkedFolderScript $script): bool
    {
        return $this->runIn(TerminalChat::query()->forAgent($actorId)->connected()->signedAfter(now()), $script);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRunning(string $processId): bool
    {
        if ($this->hasEnded($processId)) {
            return false;
        }

        $waiting = $this->runIdOf($processId)->map($this->processes->waitingStartsOf(...))->getOrElse([]);

        return $this->reports->isSeenRunning($processId) || in_array($processId, $waiting, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function printedBy(string $processId): Option
    {
        return $this->reports->outputOf($processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(string $processId): void
    {
        if ($this->hasEnded($processId)) {
            return;
        }

        foreach ($this->runIdOf($processId) as $runId) {
            $this->processes->addStop($runId, $processId);
        }
    }

    /**
     * Has the terminal of the chat that connected last run the script; whether there is one.
     *
     * @param  ModelQuery<TerminalChat>  $chats
     * @param  LinkedFolderScript  $script
     * @return bool
     */
    private function runIn(ModelQuery $chats, LinkedFolderScript $script): bool
    {
        foreach ($chats->latest('connected_until')->limit(1)->get() as $chat) {
            $start = TerminalProcessStartData::from([
                'process' => $script->processId,
                'command' => $script->text,
                'key' => $script->key,
            ]);

            $withoutKey = str_replace($script->key, '***', $script->text);

            $this->segments->registerProcess($chat->agent_actor_id, $start->process, $withoutKey, $start->key);

            $this->processes->addStart($chat->driver_run_id, $start);

            return true;
        }

        return false;
    }

    /**
     * Whether the terminal reported the end of the process, or no terminal was given it.
     */
    private function hasEnded(string $processId): bool
    {
        return $this->reader->segment($processId)
            ->filter(static fn (ShellSegmentTime $time): bool => $time->stoppedAt->isEmpty())
            ->isEmpty();
    }

    /**
     * The run of the terminal that was given the process; none when its chat is gone.
     *
     * @param  string  $processId
     * @return Option<string>
     */
    private function runIdOf(string $processId): Option
    {
        return $this->reader->actorOf($processId)
            ->flatMap(static fn (string $actorId): Option => TerminalChat::query()->forAgent($actorId)->option())
            ->map(static fn (TerminalChat $chat): string => $chat->driver_run_id);
    }
}
