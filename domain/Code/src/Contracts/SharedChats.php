<?php

declare(strict_types=1);

namespace Domain\Code\Contracts;

/**
 * The chats that leave this journal, named by the domain that shares them.
 */
interface SharedChats
{
    /**
     * The ids of the chats shared with another journal.
     *
     * @return list<string>
     */
    public function ids(): array;
}
