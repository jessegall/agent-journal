<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to a piece of instructions a user wrote.
 */
interface UserInstructionEvent extends BusMessage
{
    /**
     * The id of the piece the event is about.
     */
    public string $userInstructionId { get; }
}
