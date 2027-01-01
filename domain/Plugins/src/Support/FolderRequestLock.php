<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Dto\FolderRequest;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps which process on a user's machine is to send the files of a project's linked folder, and for which check run:
 * one at a time for a project, and each of them lets files in once.
 */
#[Scoped]
final readonly class FolderRequestLock
{
    /**
     * How long a request nobody closed is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps that the process is to send the files for the run; whether no other request of the project is open.
     */
    public function open(PluginCheckRun $run, string $processId): bool
    {
        return $this->cache->add(self::keyOf($run->project_id), [
            'runId' => $run->id,
            'processId' => $processId,
            'openedAt' => CarbonImmutable::now()->getTimestamp(),
        ], self::KEPT_SECONDS_LIMIT);
    }

    /**
     * The open request for the files of the project; none while no process is to send them.
     *
     * @param  string  $projectId
     * @return Option<FolderRequest>
     */
    public function findOpen(string $projectId): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($projectId)))->map(self::requestOf(...));
    }

    /**
     * Whether the process is the one that is to send the files for the run, and sends them for the first time.
     */
    public function accept(PluginCheckRun $run, string $processId): bool
    {
        return $this->isOpenFor($run, $processId)
            && $this->cache->add(self::keyOf($run->project_id).":{$processId}", true, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Closes the request the process was to answer, so another can follow; a newer request stays open.
     */
    public function close(string $projectId, string $processId): void
    {
        $isOpen = $this->findOpen($projectId)
            ->filter(static fn (FolderRequest $request): bool => $request->processId === $processId)
            ->isDefined();

        if ($isOpen) {
            $this->cache->forget(self::keyOf($projectId));
        }
    }

    /**
     * Whether the open request of the project is the one the process answers for the run.
     */
    private function isOpenFor(PluginCheckRun $run, string $processId): bool
    {
        return $this->findOpen($run->project_id)
            ->filter(static fn (FolderRequest $request): bool => $request->runId === $run->id)
            ->filter(static fn (FolderRequest $request): bool => $request->processId === $processId)
            ->isDefined();
    }

    /**
     * The request as it was kept.
     *
     * @param  array{runId: string, processId: string, openedAt: int}  $kept
     * @return FolderRequest
     */
    private static function requestOf(array $kept): FolderRequest
    {
        $openedAt = CarbonImmutable::createFromTimestamp($kept['openedAt']);

        return new FolderRequest($kept['runId'], $kept['processId'], $openedAt);
    }

    /**
     * The cache key of the request of the project.
     */
    private static function keyOf(string $projectId): string
    {
        return "plugin-folder-request:{$projectId}";
    }
}
