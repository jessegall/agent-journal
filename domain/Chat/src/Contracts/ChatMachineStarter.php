<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Data\ChatMachineData;
use Domain\Chat\Dto\ChatMachineStart;

/**
 * Supplies machines for a new conversation and prepares the one selected.
 */
interface ChatMachineStarter
{
    /**
     * The machines of the viewer by their names, also those that take no chat now, with why.
     *
     * @return list<ChatMachineData>
     */
    public function offers(): array;

    /**
     * Reserves the conversation's project on the selected machine.
     */
    public function prepare(ChatMachineStart $start): void;
}
