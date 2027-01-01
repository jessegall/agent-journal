<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Contracts\ShippedFileSource;
use App\Engine\Publishing\Contracts\YieldingFileSource;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use App\Engine\States\CurrentWalk;
use Illuminate\Container\Attributes\Scoped;

/**
 * Collects the files every source gives an agent, the engine's own and those of enabled domains, each destination once.
 */
#[Scoped]
final readonly class AgentFileGatherer
{
    public function __construct(private Journal $journal, private CurrentWalk $walk) {}

    /**
     * The agent's files by destination; refused when two claim one destination, also when they differ only in capitals,
     * except that a yielding source's file is left out where another claims its destination.
     *
     * @param  PublicationRequest  $request
     * @return list<AgentFile>
     */
    public function filesFor(PublicationRequest $request): array
    {
        // What the sources read of the agent holds for all its files.
        return $this->walk->alone(fn (): array => $this->gather($request));
    }

    /**
     * The files of each of the agents, in the order of the requests, with what is the same for all of them read once.
     *
     * @param  list<PublicationRequest>  $requests
     * @return list<list<AgentFile>>
     */
    public function filesForEach(array $requests): array
    {
        return $this->walk->alone(fn (): array => array_map($this->gather(...), $requests));
    }

    /**
     * The files of every source for the request.
     *
     * @param  PublicationRequest  $request
     * @return list<AgentFile>
     */
    private function gather(PublicationRequest $request): array
    {
        $files = [];
        $yielding = [];

        foreach ($this->sources() as $source) {
            if ($source instanceof YieldingFileSource) {
                array_push($yielding, ...$source->filesFor($request));
            } else {
                array_push($files, ...$source->filesFor($request));
            }
        }

        self::assertDestinationsUnique($files);

        return [...$files, ...self::unclaimed($yielding, $files)];
    }

    /**
     * The files of the agent's version in use after an update of the journal: those that hold texts the journal ships with
     * these as they are now, and the others as they are in use.
     *
     * @param  Actor  $agent
     * @param  list<AgentFile>  $inUse
     * @return list<AgentFile>
     */
    public function filesAfterUpdate(Actor $agent, array $inUse): array
    {
        $files = [];

        foreach ($this->journal->extensions()->implementing(ShippedFileSource::class)->make() as $source) {
            array_push($files, ...$source->filesAfterUpdate($agent));
        }

        return [...$files, ...self::unclaimed($inUse, $files)];
    }

    /**
     * The yielding files whose destination no other file claims, the first of each destination.
     *
     * @param  list<AgentFile>  $yielding
     * @param  list<AgentFile>  $files
     * @return list<AgentFile>
     */
    private static function unclaimed(array $yielding, array $files): array
    {
        $claimed = array_flip(array_map(self::keyOf(...), $files));
        $kept = [];

        foreach ($yielding as $file) {
            $key = self::keyOf($file);

            if (! array_key_exists($key, $claimed)) {
                $claimed[$key] = true;

                $kept[] = $file;
            }
        }

        return $kept;
    }

    /**
     * The destination of the file, without regard to capitals.
     */
    private static function keyOf(AgentFile $file): string
    {
        return strtolower($file->destination()->key());
    }

    /**
     * Refuses two files that claim one destination, also when they differ only in capitals.
     *
     * @param  list<AgentFile>  $files
     * @return void
     */
    private static function assertDestinationsUnique(array $files): void
    {
        $claimed = [];

        foreach ($files as $file) {
            $key = self::keyOf($file);

            if (array_key_exists($key, $claimed)) {
                throw PublicationRefused::duplicate($file->destination()->relative);
            }

            $claimed[$key] = true;
        }
    }

    /**
     * The engine's sources, then those of every enabled domain.
     *
     * @return list<AgentFileSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(AgentFileSource::class)->make();
    }
}
