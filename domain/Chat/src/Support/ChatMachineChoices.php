<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\Contracts\ReloadSignalReader;
use Domain\Chat\Contracts\ChatMachineStarter;
use Domain\Chat\Data\ChatMachineData;
use Domain\Chat\Dto\ChatMachineStart;
use Domain\Chat\Exceptions\ChatStartRefused;

/**
 * Reads the machines offered for new chats and prepares the selected copy.
 */
final readonly class ChatMachineChoices
{
    public function __construct(private Journal $journal, private ReloadSignalReader $reloadSignals) {}

    /**
     * The machines of this viewer, also those that take no chat now.
     *
     * @return list<ChatMachineData>
     */
    public function offers(): array
    {
        foreach ($this->starters() as $starter) {
            return $starter->offers();
        }

        return [];
    }

    /**
     * The event groups that change the machines or whether they take a chat.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array
    {
        return $this->reloadSignals->signalsOf(...array_map(get_class(...), $this->starters()));
    }

    /**
     * Gives the new chat its selected copy, or refuses when no machine provider is enabled.
     */
    public function prepare(ChatMachineStart $start): void
    {
        foreach ($this->starters() as $starter) {
            $starter->prepare($start);

            return;
        }

        throw ChatStartRefused::machinesUnavailable();
    }

    /**
     * What gives machines, of every domain that is on.
     *
     * @return list<ChatMachineStarter>
     */
    private function starters(): array
    {
        return $this->journal->extensions()->implementing(ChatMachineStarter::class)->make();
    }
}
