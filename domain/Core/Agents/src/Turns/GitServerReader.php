<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\SessionSettings;
use Domain\Core\Agents\Contracts\GitServerSource;
use Domain\Core\Agents\InboxSubject;

/**
 * Reads the Git servers a turn reaches through the journal.
 */
final readonly class GitServerReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The servers a turn of the agent with the settings may know of, each once.
     *
     * @param  string  $actorId
     * @param  SessionSettings  $settings
     * @return list<string>
     */
    public function serversFor(string $actorId, SessionSettings $settings): array
    {
        $subjects = [InboxSubject::of($settings->recordId), ...$settings->addedSubjects];
        $servers = [];

        foreach ($this->journal->extensions()->implementing(GitServerSource::class)->make() as $source) {
            array_push($servers, ...$source->serversFor($actorId, $subjects));
        }

        return array_values(array_unique($servers));
    }
}
