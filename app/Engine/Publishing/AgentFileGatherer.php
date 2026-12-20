<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Exceptions\PublicationRefused;

/**
 * Collects the files every source gives an agent, the engine's own and those of enabled domains, each destination once.
 */
final readonly class AgentFileGatherer
{
    public function __construct(private Journal $journal) {}

    /**
     * The agent's files by destination; refused when two claim one destination, also when they differ only in capitals.
     *
     * @param  PublicationRequest  $request
     * @return list<AgentFile>
     */
    public function filesFor(PublicationRequest $request): array
    {
        $files = [];

        foreach ($this->sources() as $source) {
            array_push($files, ...$source->filesFor($request));
        }

        self::assertDestinationsUnique($files);

        return $files;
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
            $key = strtolower($file->destination()->key());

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
