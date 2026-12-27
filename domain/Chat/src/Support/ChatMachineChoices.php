<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Chat\Contracts\ChatMachineStarter;
use Domain\Chat\Dto\ChatMachineStart;
use Domain\Chat\Exceptions\ChatStartRefused;

/**
 * Reads the machines offered for new chats and prepares the selected copy.
 */
final readonly class ChatMachineChoices
{
    public function __construct(private Journal $journal) {}

    /**
     * The machine names available to this viewer.
     *
     * @return list<string>
     */
    public function offers(): array
    {
        foreach ($this->journal->extensions()->implementing(ChatMachineStarter::class)->make() as $starter) {
            return $starter->offers();
        }

        return [];
    }

    /**
     * Gives the new chat its selected copy, or refuses when no machine provider is enabled.
     */
    public function prepare(ChatMachineStart $start): void
    {
        foreach ($this->journal->extensions()->implementing(ChatMachineStarter::class)->make() as $starter) {
            $starter->prepare($start);

            return;
        }

        throw ChatStartRefused::machinesUnavailable();
    }
}
