<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\PrivatePathRule;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use App\Engine\States\Data\FolderReachData;
use Closure;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\FolderReach;
use Domain\Core\Agents\Support\OutsidePathReader;
use Domain\Core\Agents\Support\OutsideReach;
use Domain\Core\Agents\Support\ProjectCopyReader;
use Domain\Core\Agents\Support\WalkedAgentReader;

/**
 * Keeps the shell lines and the file tools of a child agent on a user's machine inside its own folder.
 */
final readonly class FolderGuard
{
    /**
     * The tool that searches the contents of the files in a folder.
     */
    private const string SEARCH_TOOL = 'Grep';

    /**
     * The most paths a refusal names.
     */
    private const int NAMED_LIMIT = 32;

    /**
     * The most characters of a path a refusal shows.
     */
    private const int PATH_LENGTH_LIMIT = 200;

    /**
     * The most files one call may name, as a patch does.
     */
    private const int FILES_LIMIT = 1000;

    public function __construct(
        private WalkedAgentReader $agents,
        private ProjectCopyReader $copies,
        private AccountProviderRegistry $providers,
        private OutsideReach $outsideReach,
        private OutsidePathReader $outsidePaths,
        private PrivatePathRule $private,
    ) {}

    /**
     * Whether the agent has to stay in its folder, so what it may reach depends on the files it names.
     */
    public function holdsInFolder(string $actorId): bool
    {
        return $this->guardedAgentOf($actorId)->isDefined();
    }

    /**
     * Where the agent may go; none for an agent that may go anywhere, or whose folder is not known yet.
     *
     * @param  string  $actorId
     * @param  list<string>  $namedFolders  what was named to it outside its folder
     * @return Option<FolderReachData>
     */
    public function reachDataOf(string $actorId, array $namedFolders): Option
    {
        return $this->ownReachOf($actorId)->map(
            fn (FolderReach $reach): FolderReachData => FolderReachData::from([
                'folder' => $reach->folder,
                'startFolder' => $reach->currentFolder,
                'copiesFolder' => $this->copies->copiesFolder,
                'home' => $reach->home(),
                'openFolders' => $reach->openFolders(),
                'namedFolders' => $namedFolders,
                'readsOutside' => $this->outsideReach->letsReadAll($actorId),
                'outputFolders' => $this->providers->openRunFolders(),
                'driverFolders' => $this->providers->homeCacheFolders(),
            ]),
        );
    }

    /**
     * The paths outside its folder that others named to the agent; empty for an agent that may go anywhere.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function foldersNamedTo(string $actorId): array
    {
        $machineActorId = $this->machineActorIdOf($actorId);

        return $this->ownReachOf($actorId)
            ->map($this->outsidePaths->foldersNamedTo($machineActorId, ?))
            ->getOrElse([]);
    }

    /**
     * The paths outside its folder that one new text names to the agent; empty for an agent that may go anywhere.
     *
     * @param  string  $actorId
     * @param  string  $text
     * @return list<string>
     */
    public function foldersNamedIn(string $actorId, string $text): array
    {
        // A path has a slash, so most texts need no look at the agent.
        if (! str_contains($text, '/')) {
            return [];
        }

        return $this->ownReachOf($actorId)
            ->map($this->outsidePaths->foldersNamedIn([$text], ?))
            ->getOrElse([]);
    }

    /**
     * What the agent may reach from the folder it started in.
     *
     * @param  string  $actorId
     * @return Option<FolderReach>
     */
    private function ownReachOf(string $actorId): Option
    {
        return $this->guardedAgentOf($actorId)
            ->flatMap(fn (): Option => $this->startFolderOf($actorId))
            ->map($this->reachFrom(?, $actorId));
    }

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
            // Nothing of such a line is read, so where it goes cannot be told.
            if ($line->outcome->isOneOf(LineOutcome::Invalid, LineOutcome::LimitExceeded)) {
                return new Some(__('agents.prompts.write_command_out'));
            }

            try {
                $walked = $this->walkedOutside($actorId, $line, $reach);
                $outside = $walked === [] ? $this->outsideOf($actorId, $line, $reach) : [];
            } catch (AgentRefused $tooLarge) {
                return new Some($tooLarge->getMessage());
            }

            if ($walked !== []) {
                return new Some($this->refusalFor($reach, $walked));
            }


            if ($outside !== [] && ! $this->isReadAllowedOutside($actorId, $line, $outside)) {
                return new Some($this->refusalFor($reach, $outside));
            }
        }

        return new None();
    }

    /**
     * Why a tool that reads or changes files must be refused, as one of them lies outside the folder; none when it may
     * run. A tool that only reads also opens what the child agent may read there.
     *
     * @param  string  $actorId
     * @param  HookCall  $call
     * @return Option<string>
     */
    public function fileRefusalOf(string $actorId, HookCall $call): Option
    {
        $isSearch = $call->toolName->select(self::SEARCH_TOOL)->isDefined();

        if ($call->filePaths === [] && ! $isSearch) {
            return new None();
        }

        foreach ($this->reachOf($actorId, $call) as $reach) {
            if (count($call->filePaths) > self::FILES_LIMIT) {
                return new Some(__('agents.prompts.too_much_to_check'));
            }

            $onlyReads = $call->toolType->is(ToolType::Read);
            $walked = $this->walkedFolders($isSearch, $actorId, $call, $reach);

            if ($walked !== []) {
                return new Some($this->refusalFor($reach, $walked));
            }

            $isOpen = $this->openPathsOf($actorId, $onlyReads, $reach);
            $outside = $reach->filesOutside($call->filePaths, $isOpen, $this->private->matches(...));

            if ($outside === []) {
                continue;
            }

            if (! $onlyReads || ! $this->outsideReach->letsRead($actorId, $outside)) {
                return new Some($this->refusalFor($reach, $outside));
            }
        }

        return new None();
    }

    /**
     * The words of a refusal, with the paths that lie outside the folder.
     *
     * @param  FolderReach  $reach
     * @param  list<string>  $outside
     * @return string
     */
    private function refusalFor(FolderReach $reach, array $outside): string
    {
        return __('agents.prompts.outside_own_folder', [
            'folder' => $reach->folder,
            'paths' => implode(', ', array_map(self::shortened(...), array_slice($outside, 0, self::NAMED_LIMIT))),
        ]);
    }

    /**
     * The path, a long one with its middle left out.
     */
    private static function shortened(string $path): string
    {
        $length = mb_strlen($path);

        if ($length <= self::PATH_LENGTH_LIMIT) {
            return $path;
        }

        $half = intdiv(self::PATH_LENGTH_LIMIT, 2);

        return mb_substr($path, 0, $half).'…'.mb_substr($path, $length - $half + 1);
    }

    /**
     * What the commands of a local child agent may reach, and those of a native child its driver started; none for
     * any other agent. A process runs in the folder of its run, wherever the shell stands.
     *
     * @param  string  $actorId
     * @param  HookCall  $call
     * @return Option<FolderReach>
     */
    private function reachOf(string $actorId, HookCall $call): Option
    {
        return $this->guardedAgentOf($actorId)
            ->flatMap(fn (): Option => $this->commandFolderOf($actorId, $call))
            ->map($this->reachFrom(?, $actorId));
    }

    /**
     * The folder the command of the call runs in; none when neither the call nor the run says.
     *
     * @param  string  $actorId
     * @param  HookCall  $call
     * @return Option<string>
     */
    private function commandFolderOf(string $actorId, HookCall $call): Option
    {
        if ($call->processCommand()->isDefined()) {
            return $this->startFolderOf($actorId);
        }

        return $call->workingFolder();
    }

    /**
     * The agent whose driver runs on the machine, when it has to stay in its folder; none for any other agent.
     *
     * @param  string  $actorId
     * @return Option<Agent>
     */
    private function guardedAgentOf(string $actorId): Option
    {
        return $this->agents->agentOf($this->machineActorIdOf($actorId))
            ->filter(static fn (Agent $agent): bool => $agent->isLocal())
            ->filter($this->worksOnGivenPart(...));
    }

    /**
     * Whether the agent does a part of somebody's work: what was assigned to it, or what its own driver split off.
     */
    private function worksOnGivenPart(Agent $agent): bool
    {
        return $agent->isNative() || $this->agents->isAssigned($agent->actor_id);
    }

    /**
     * What the agent may use while its shell stands in the folder: the copy its run started in, or else that folder.
     */
    private function reachFrom(string $folder, string $actorId): FolderReach
    {
        $startFolder = $this->startFolderOf($actorId);
        $workFolder = $startFolder->flatMap($this->copies->copyAround(...))->orElse($startFolder);

        return FolderReach::from($folder, $this->providers->homeCacheFolders(), $workFolder);
    }

    /**
     * The agent whose driver runs on the machine: this one, or for a native child the one whose driver started it.
     */
    private function machineActorIdOf(string $actorId): string
    {
        return $this->agents->openRunOf($actorId)
            ->map(static fn (DriverRunContract $run): string => $run->machineRun()->actorId)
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
            ->flatMap(static fn (DriverRunContract $run): Option => $run->machineRun()->workingFolder);
    }

    /**
     * The paths of the line the child agent may not reach. What its own runs saved is always open to it, and a line
     * that counts as reading also reaches what it may read outside its folder.
     *
     * @param  string  $actorId
     * @param  ShellLine  $line
     * @param  FolderReach  $reach
     * @return list<string>
     */
    private function outsideOf(string $actorId, ShellLine $line, FolderReach $reach): array
    {
        $isOpen = $this->openPathsOf($actorId, $line->isReadOnly, $reach);
        $readsAll = $line->isReadOnly && $this->outsideReach->letsReadAll($actorId);
        $outside = $reach->outsideOf($line, $isOpen, $this->private->matches(...), $readsAll);
        $current = $reach->currentFolder;

        if (! $reach->isClosedFolder($current, $isOpen)) {
            return $outside;
        }

        return [...$outside, $current];
    }

    /**
     * The folders a command of the line would go through where that is not allowed.
     *
     * @param  string  $actorId
     * @param  ShellLine  $line
     * @param  FolderReach  $reach
     * @return list<string>
     */
    private function walkedOutside(string $actorId, ShellLine $line, FolderReach $reach): array
    {
        $readsAll = $line->isReadOnly && $this->outsideReach->letsReadAll($actorId);

        return $reach->walkedOutside($line, $this->openPathsOf($actorId, true, $reach), $readsAll);
    }

    /**
     * The folder a search tool goes through where that is not allowed; empty for a search of one file.
     *
     * @param  string  $actorId
     * @param  HookCall  $call
     * @param  FolderReach  $reach
     * @return list<string>
     */
    private function walkedBySearch(string $actorId, HookCall $call, FolderReach $reach): array
    {
        $named = array_first($call->filePaths) ?? $reach->currentFolder;
        $path = $reach->pathOf($named);

        if (preg_match('~\.[[:alnum:]]+$~', $path) === 1 && ! str_starts_with(basename($path), '.')) {
            return [];
        }

        return $reach->walkOf($named, $path, $this->openPathsOf($actorId, true, $reach));
    }

    /**
     * Whether a full path outside the folder is open to the child agent: what its own runs saved always is, and for
     * reading also what somebody named to it.
     *
     * @param  string  $actorId
     * @param  bool  $onlyReads
     * @param  FolderReach  $reach
     * @return Closure(string): bool
     */
    private function openPathsOf(string $actorId, bool $onlyReads, FolderReach $reach): Closure
    {
        $machineActorId = $this->machineActorIdOf($actorId);

        if ($onlyReads) {
            return $this->outsidePaths->isReadableBy($machineActorId, ?, $reach);
        }

        return $this->outsidePaths->isOutputOf($machineActorId, ?);
    }

    /**
     * Whether the line is proven to only read, at paths outside the folder that the child agent may read.
     *
     * @param  string  $actorId
     * @param  ShellLine  $line
     * @param  list<string>  $outside
     * @return bool
     */
    private function isReadAllowedOutside(string $actorId, ShellLine $line, array $outside): bool
    {
        return $line->isReadOnly && $this->outsideReach->letsRead($actorId, $outside);
    }

    /**
     * The folders a search walks.
     *
     * @param  bool  $isSearch
     * @param  string  $actorId
     * @param  HookCall  $call
     * @param  FolderReach  $reach
     * @return list<string>
     */
    private function walkedFolders(bool $isSearch, string $actorId, HookCall $call, FolderReach $reach): array
    {
        if (! $isSearch) {
            return [];
        }

        return $this->walkedBySearch($actorId, $call, $reach);
    }
}
