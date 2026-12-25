<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\FolderReach;
use Domain\Core\Agents\Support\OutsidePathReader;
use Domain\Core\Agents\Support\SubagentReach;
use Domain\Core\Agents\Support\WalkedAgentReader;

/**
 * Keeps the shell lines of a subagent on a user's machine inside its own folder.
 */
final readonly class FolderGuard
{
    public function __construct(
        private WalkedAgentReader $agents,
        private AccountProviderRegistry $providers,
        private SubagentReach $subagentReach,
        private OutsidePathReader $outsidePaths,
        private ReadOnlyLines $readOnlyLines,
    ) {}

    /**
     * Why the line must be refused, as it reaches outside the folder; none when it may run.
     *
     * @param  string  $actorId
     * @param  HookCall  $call
     * @param  ShellLine  $line
     * @return Option<string>
     */
    public function refusalOf(string $actorId, HookCall $call, ShellLine $line): Option
    {
        foreach ($this->reachOf($actorId, $call) as $reach) {
            $outside = $this->outsideOf($actorId, $line, $reach);

            if ($outside !== [] && ! $this->isReadAllowedOutside($actorId, $line, $outside)) {
                return new Some(__('agents.prompts.outside_own_folder', [
                    'folder' => $reach->folder,
                    'paths' => implode(', ', $outside),
                ]));
            }
        }

        return new None();
    }

    /**
     * What the shell lines of a local subagent may reach, and those of a native child its driver started; none for any
     * other agent.
     *
     * @param  string  $actorId
     * @param  HookCall  $call
     * @return Option<FolderReach>
     */
    private function reachOf(string $actorId, HookCall $call): Option
    {
        return $this->agents->agentOf($this->machineActorIdOf($actorId))
            ->filter(static fn (Agent $agent): bool => $agent->parent_id->isDefined() && $agent->isLocal())
            ->flatMap(static fn (): Option => $call->workingFolder())
            ->map(fn (string $folder): FolderReach => FolderReach::from(
                $folder,
                $this->providers->homeCacheFolders(),
                $this->startFolderOf($actorId),
            ));
    }

    /**
     * The agent whose driver runs on the machine: this one, or for a native child the one whose driver started it.
     */
    private function machineActorIdOf(string $actorId): string
    {
        return $this->agents->openRunOf($actorId)
            ->map(static fn (DriverRun $run): string => $run->machineRun()->actor_id)
            ->getOrElse($actorId);
    }

    /**
     * The folder the agent's run started in; none when the run does not say.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function startFolderOf(string $actorId): Option
    {
        return $this->agents->openRunOf($actorId)
            ->flatMap(static fn (DriverRun $run): Option => $run->machineRun()->working_folder);
    }

    /**
     * The paths of the line the subagent may not reach. What its own runs saved is always open to it, and a line that
     * counts as reading also reaches what it may read outside its folder.
     *
     * @param  string  $actorId
     * @param  ShellLine  $line
     * @param  FolderReach  $reach
     * @return list<string>
     */
    private function outsideOf(string $actorId, ShellLine $line, FolderReach $reach): array
    {
        $machineActorId = $this->machineActorIdOf($actorId);

        if (! $this->countsAsReading($line)) {
            return $reach->outsideOf(
                $line,
                fn (string $path): bool => $this->outsidePaths->isOutputOf($machineActorId, $path),
            );
        }

        return $reach->outsideOf(
            $line,
            fn (string $path): bool => $this->outsidePaths->isReadableBy($machineActorId, $path, $reach),
        );
    }

    /**
     * Whether the line counts as one that only reads: it is proven to, or the journal does not take it apart, such as one
     * with a loop.
     */
    private function countsAsReading(ShellLine $line): bool
    {
        return $line->outcome->isNot(LineOutcome::Complete) || $this->readOnlyLines->includes($line);
    }

    /**
     * Whether the line counts as reading, at paths outside the folder that the subagent may read.
     *
     * @param  string  $actorId
     * @param  ShellLine  $line
     * @param  list<string>  $outside
     * @return bool
     */
    private function isReadAllowedOutside(string $actorId, ShellLine $line, array $outside): bool
    {
        return $this->countsAsReading($line) && $this->subagentReach->letsRead($actorId, $outside);
    }
}
