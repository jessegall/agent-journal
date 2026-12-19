<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use Tests\Support\ScreenWalk\ScreenVisit;
use Tests\Support\ScreenWalk\TourWalk;

/**
 * What one walk through the installer came to: the walk itself, and the machine before and after it.
 */
final readonly class WalkOutcome
{
    public function __construct(
        public TourWalk $walk,
        public MachineState $before,
        public MachineState $after,
    ) {}

    /**
     * The screens passed, in order, a screen shown again standing again.
     *
     * @return list<string>
     */
    public function screens(): array
    {
        return array_map(self::screenOf(...), $this->walk->visits);
    }

    /**
     * Whether the user took the move on the screen.
     */
    public function hasTaken(string $screen, string $move): bool
    {
        foreach ($this->walk->visits as $visit) {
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
     * The docker calls the walk made.
     *
     * @return list<string>
     */
    public function dockerCalls(): array
    {
        return array_values(array_slice($this->after->dockerCalls, count($this->before->dockerCalls)));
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
     * The walk as it stands in a failure: the route, the screens with their moves, the end and what was shown.
     */
    public function report(): string
    {
        return $this->walk->report()."\nDocker calls: ".implode(' | ', $this->dockerCalls());
    }

    /**
     * The screen of a visit.
     */
    private static function screenOf(ScreenVisit $visit): string
    {
        return $visit->screen;
    }

    /**
     * Whether a folder holds a finished journal.
     */
    private static function isFinished(FolderStatus $status): bool
    {
        return $status->is(FolderStatus::Finished);
    }
}
