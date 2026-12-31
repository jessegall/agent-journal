<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Core\Agents\Contracts\AgentChoiceSource;

/**
 * Finds the choices an agent may take on other drivers than one.
 */
final readonly class OtherDriverChoices
{
    public function __construct(private Journal $journal) {}

    /**
     * The choices for the other drivers that the agent may take; none when nothing says so.
     *
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @return list<AgentChoice>
     */
    public function besides(string $actorId, AccountProvider $provider): array
    {
        foreach ($this->journal->extensions()->implementing(AgentChoiceSource::class)->make() as $source) {
            foreach ($source->choiceOf($actorId) as $choice) {
                return $choice->besides($provider);
            }
        }

        return [];
    }
}
