<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessMemoryReader;
use App\Engine\Shell\ProcessWaitRecorder;
use App\Http\Data\ProcessAdditionData;
use App\Http\Data\ProcessMemoryData;
use App\Http\Data\ProcessProgressData;
use App\Http\Data\ShownProcessData;
use App\Http\Dto\ProcessFollower;
use App\Http\Support\ProcessProgressReader;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;

/**
 * Sends what the followed processes did since the last round to the pages that show them: each process is read once,
 * however many pages follow it, and one that did nothing is left out.
 */
final readonly class ProcessBroadcaster
{
    private const string SENT = 'processes.shown:';

    public function __construct(
        private ProcessFollowers $followers,
        private ProcessProgressReader $progress,
        private ProcessMemoryReader $memory,
        private ProcessWaitRecorder $waits,
        private Repository $cache,
        private Dispatcher $events,
    ) {}

    /**
     * Looks at every followed process once.
     */
    public function __invoke(): void
    {
        $followers = new Collection($this->followers->all())->groupBy('processId');

        if ($followers->isEmpty()) {
            return;
        }

        $processes = Process::query()->withoutOutput()
            ->withMachineRuns()
            ->whereKey($followers->keys())
            ->get()
            ->toBase();

        $ends = $this->progress->endsOf($processes);
        $progress = ProcessProgressReader::progressIn($ends);
        $lines = ProcessProgressReader::linesIn($ends, self::openIdsAmong($followers));
        $memories = $this->memory->memoriesOf($processes);

        foreach ($processes as $process) {
            foreach (Option::fromArraysValue($ends, $process->id) as $observation) {
                foreach ($observation->waitSignal as $isWaiting) {
                    $this->waits->record($process, $isWaiting);
                }
            }
        }

        foreach ($processes as $process) {
            $shownProgress = Option::fromArraysValue($progress, $process->id);

            $shown = ShownProcessData::from([
                'processId' => $process->id,
                'isOver' => ! $process->status->isPending(),
                'progress' => $shownProgress->map(ProcessProgressData::ofProgress(...)),
                'memory' => Option::fromArraysValue($memories, $process->id)->map(ProcessMemoryData::ofMemory(...)),
            ]);

            $this->show($followers[$process->id], $shown, Option::fromArraysValue($lines, $process->id));
        }
    }

    /**
     * Sends one process to its followers: what it printed to those with its output open, how it is to all of them.
     *
     * @param  Collection<int, ProcessFollower>  $followers
     * @param  ShownProcessData  $shown
     * @param  Option<string>  $lines  the last lines as they are now
     */
    private function show(Collection $followers, ShownProcessData $shown, Option $lines = new None()): void
    {
        $key = self::SENT.$shown->processId;
        $facts = $shown->toArray();
        $sentLines = Option::fromValue($this->cache->get("{$key}:lines"))->map(strval(...));
        $isNews = $this->cache->get("{$key}:facts") !== $facts;
        $addition = $lines->flatMap(ProcessAdditionData::of(?, $sentLines));

        if (! $isNews && $addition->isEmpty()) {
            return;
        }

        foreach ($lines as $printed) {
            $this->cache->put("{$key}:lines", $printed, ProcessFollowers::SECONDS);
        }

        $this->cache->put("{$key}:facts", $facts, ProcessFollowers::SECONDS);

        foreach ($followers->groupBy('userId') as $userId => $places) {
            $isOpen = $places->contains(static fn (ProcessFollower $follower): bool => $follower->isOpen);
            $printed = $addition->filter(static fn (): bool => $isOpen);

            if ($isNews || $printed->isDefined()) {
                $this->events->dispatch(new ProcessShown($userId, $shown->withAddition($printed)));
            }
        }
    }

    /**
     * The processes of which somebody has the output open.
     *
     * @param  Collection<string, Collection<int, ProcessFollower>>  $followers
     * @return list<string>
     */
    private static function openIdsAmong(Collection $followers): array
    {
        return $followers->flatten()->where('isOpen', true)->pluck('processId')->unique()->values()->all();
    }
}
