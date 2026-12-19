<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * What one walk through the installer came to: the screens it passed with the moves taken, how the installer ended,
 * what the terminal showed then, everything the installer wrote to it, and the machine before and after.
 */
final readonly class WalkOutcome
{
    /**
     * @param  InstallerRoute  $route
     * @param  list<ScreenVisit>  $visits
     * @param  int|null  $exitCode
     * @param  string  $shownAtEnd
     * @param  string  $output
     * @param  string|null  $problem
     * @param  int  $overridesTaken
     * @param  MachineState  $before
     * @param  MachineState  $after
     * @param  bool  $isStopped  whether the walk stopped the installer with Ctrl+C once the screen after its route showed
     */
    public function __construct(
        public InstallerRoute $route,
        public array $visits,
        public int|null $exitCode,
        public string $shownAtEnd,
        public string $output,
        public string|null $problem,
        public int $overridesTaken,
        public MachineState $before,
        public MachineState $after,
        public bool $isStopped = false,
    ) {}

    /**
     * The screens passed, in order, a screen shown again standing again.
     *
     * @return list<string>
     */
    public function screens(): array
    {
        return array_map(self::screenOf(...), $this->visits);
    }

    /**
     * Whether the walk showed the screen.
     */
    public function hasShown(string $screen): bool
    {
        return in_array($screen, $this->screens(), true);
    }

    /**
     * Whether the walk showed the screen after it took the last move its route named, so a move there can follow.
     */
    public function hasShownAfterRoute(string $screen): bool
    {
        return in_array($screen, $this->screensAfterRoute(), true);
    }

    /**
     * The screens the walk showed after it took the last move its route named, each once, in order.
     *
     * @return list<string>
     */
    public function screensAfterRoute(): array
    {
        $after = [];

        foreach ($this->visits as $visit) {
            $after = $visit->isRouteMove ? [] : [...$after, $visit->screen];
        }

        return array_values(array_unique($after));
    }

    /**
     * Whether the user took the move on the screen.
     */
    public function hasTaken(string $screen, string $move): bool
    {
        foreach ($this->visits as $visit) {
            if ($visit->screen === $screen && $visit->move?->key === $move) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the user confirmed deleting a journal that was there before.
     */
    public function hasConfirmedReplacing(): bool
    {
        return $this->hasTaken('install-replace', 'item:replace');
    }

    /**
     * Whether every move of the route was taken.
     */
    public function hasTakenRoute(): bool
    {
        return $this->overridesTaken === count($this->route->overrides);
    }

    /**
     * The docker calls the walk made.
     *
     * @return list<string>
     */
    public function dockerCalls(): array
    {
        return array_values(array_slice($this->after->dockerCalls, count($this->before->dockerCalls)));
    }

    /**
     * The commands the walk ran as administrator.
     *
     * @return list<string>
     */
    public function adminCalls(): array
    {
        return array_values(array_slice($this->after->adminCalls, count($this->before->adminCalls)));
    }

    /**
     * The temporary files the walk left that were not there before it.
     *
     * @return list<string>
     */
    public function temporaryLeftovers(): array
    {
        return array_values(array_diff($this->after->temporaryEntries, $this->before->temporaryEntries));
    }

    /**
     * The folders the walk made that are still there.
     *
     * @return list<string>
     */
    public function foldersMadeAndKept(): array
    {
        $kept = [];

        foreach ($this->after->folders as $folder => $status) {
            if ($this->before->folder($folder)->is(FolderStatus::Absent) && $status->isNot(FolderStatus::Absent)) {
                $kept[] = $folder;
            }
        }

        return $kept;
    }

    /**
     * The folders that hold a finished journal after the walk.
     *
     * @return list<string>
     */
    public function finishedFolders(): array
    {
        return array_keys(array_filter($this->after->folders, self::isFinished(...)));
    }

    /**
     * Whether the last stage of the journal was installed in the cluster.
     */
    public function hasInstalledInCluster(): bool
    {
        return preg_grep('/^helm upgrade --install journal .* stage=serve /', $this->dockerCalls()) !== [];
    }

    /**
     * The lines of everything the installer wrote that hold the pattern, such as a shell's error.
     *
     * @param  string  $pattern
     * @return list<string>
     */
    public function outputLinesMatching(string $pattern): array
    {
        $lines = preg_split('/[\r\n]+/', $this->output) ?: [];

        return array_values(preg_grep($pattern, $lines) ?: []);
    }

    /**
     * The walk as it stands in a failure: the route, the screens with their moves, the end and what was shown.
     */
    public function report(): string
    {
        $visits = implode("\n  ", array_map(self::visitName(...), $this->visits));
        $problem = $this->problem ?? 'none';
        $exit = $this->exitCode ?? 'none';

        return "Route: {$this->route->name()}\nScreens:\n  {$visits}\nExit: {$exit}\nProblem: {$problem}\n"
            .'Docker calls: '.implode(' | ', $this->dockerCalls())."\nShown at the end:\n{$this->shownAtEnd}";
    }

    /**
     * The screen of a visit.
     */
    private static function screenOf(ScreenVisit $visit): string
    {
        return $visit->screen;
    }

    /**
     * The name of a visit.
     */
    private static function visitName(ScreenVisit $visit): string
    {
        return $visit->name();
    }

    /**
     * Whether a folder holds a finished journal.
     */
    private static function isFinished(FolderStatus $status): bool
    {
        return $status->is(FolderStatus::Finished);
    }
}
