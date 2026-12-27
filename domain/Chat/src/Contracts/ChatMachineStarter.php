<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Dto\ChatMachineStart;

/**
 * Supplies machines for a new conversation and prepares the one selected.
 */
interface ChatMachineStarter
{
    /**
     * The machine names the viewer may choose.
     *
     * @return list<string>
     */
    public function offers(): array;

    /**
     * Reserves the conversation's project on the selected machine.
     */
    public function prepare(ChatMachineStart $start): void;
}
