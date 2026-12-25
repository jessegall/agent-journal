<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Contracts\GitServerSource;

/**
 * Reads the Git servers a turn in a container reaches through the journal.
 */
final readonly class GitServerReader
{
    /**
     * The variable that holds the servers, with a space between them.
     */
    public const string SERVERS_VARIABLE = 'JOURNAL_GIT_SERVERS';

    public function __construct(private Journal $journal) {}

    /**
     * The servers as a variable of the driver, empty when there is none, so a server that is gone is forgotten too.
     */
    public function variablesFor(string $actorId): EnvironmentVariableBag
    {
        $servers = [];

        foreach ($this->journal->extensions()->implementing(GitServerSource::class)->make() as $source) {
            array_push($servers, ...$source->serversFor($actorId));
        }

        return new EnvironmentVariableBag()->with(self::SERVERS_VARIABLE, implode(' ', array_unique($servers)));
    }
}
