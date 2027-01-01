<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Agents\Contracts\AgentWorkSource;
use Domain\Core\Agents\Dto\OpenWork;

/**
 * Reads what an agent has not finished, from every domain that gives agents work.
 */
final readonly class AgentWorkReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The unfinished work of the actor that it is not fine to be quiet about.
     *
     * @param  string  $actorId
     * @return list<OpenWork>
     */
    public function loudWorkOf(string $actorId): array
    {
        $works = [];

        foreach ($this->sources() as $source) {
            $works = [...$works, ...$source->openWorkOf([$actorId])];
        }

        $loud = collect($works)->reject(static fn (OpenWork $work): bool => $work->isQuietFine)->values()->all();

        return self::countedOnce($loud);
    }

    /**
     * The work no domain takes over by itself; each domain is asked about its own.
     *
     * @param  string  $actorId
     * @param  callable  $takeOver  whether the domain gave the work to somebody else
     * @return list<OpenWork>
     */
    public function notTakenOver(string $actorId, callable $takeOver): array
    {
        $left = [];

        foreach ($this->sources() as $source) {
            foreach ($source->openWorkOf([$actorId]) as $work) {
                if (! $work->isQuietFine && ! $takeOver($source, $work)) {
                    $left[] = $work;
                }
            }
        }

        return self::countedOnce($left);
    }

    /**
     * The work without the goals whose brief is in it, as the two are one piece of work.
     *
     * @param  list<OpenWork>  $works
     * @return list<OpenWork>
     */
    private static function countedOnce(array $works): array
    {
        $messageIds = [];

        foreach ($works as $work) {
            if ($work->record->type === 'message') {
                $messageIds[] = $work->record->id;
            }
        }

        $isAskedFor = static fn (OpenWork $work): bool => $work->coveredBy
            ->filter(static fn (string $id): bool => in_array($id, $messageIds, true))
            ->isDefined();

        return collect($works)->reject($isAskedFor)->values()->all();
    }

    /**
     * The domains that give agents work.
     *
     * @return list<AgentWorkSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(AgentWorkSource::class)->make();
    }
}
