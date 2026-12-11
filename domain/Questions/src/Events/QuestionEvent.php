<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a question.
 */
interface QuestionEvent extends BusMessage
{
    /**
     * The number the record goes by.
     */
    public int $number { get; }

    /**
     * The id of the question the event is about.
     */
    public string $questionId { get; }
}
