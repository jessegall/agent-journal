<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Enums;

/**
 * How a guard's refusal of a message of an agent is handled.
 */
enum MessageGuarding
{
    /**
     * The writer is told of the refusal at its next tool.
     */
    case Noticed;

    /**
     * The writer reads the refusal as the answer of its call.
     */
    case Answered;

    /**
     * The journal wrote the words in the writer's name, which no guard judges.
     */
    case JournalWords;
}
