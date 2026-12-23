<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use Illuminate\Support\Carbon;

/**
 * Which message it is and who wrote it when, without what it says. Reading it opens nothing.
 */
interface MessageHeader extends ApiRecord
{
    /**
     * The inbox the message is in.
     */
    public string $inboxId { get; }

    /**
     * The actor who wrote it.
     */
    public string $actorId { get; }

    /**
     * Its number.
     */
    public int $number { get; }

    /**
     * The version of its text, one higher each time the text changes.
     */
    public int $version { get; }

    /**
     * When it was written.
     */
    public Carbon $createdAt { get; }
}
