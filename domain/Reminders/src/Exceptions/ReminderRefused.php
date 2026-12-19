<?php

declare(strict_types=1);

namespace Domain\Reminders\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a reminder is refused.
 */
final class ReminderRefused extends DomainRefusal
{
    /**
     * The refusal for moving a reminder that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('reminder.ended', __('reminders.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }
}
