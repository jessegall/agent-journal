<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Data\ChatMachineData;

/**
 * Offers the machines a user may start a chat on.
 */
interface ChatMachineSource
{
    /**
     * The machines of the viewer by their names, also those that take no chat now, with why.
     *
     * @return list<ChatMachineData>
     */
    public function offers(): array;

    /**
     * The page where the viewer connects a machine.
     */
    public function connectHref(): string;
}
