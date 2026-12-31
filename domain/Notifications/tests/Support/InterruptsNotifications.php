<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Support;

use Domain\Notifications\Models\Notification;
use LogicException;

/**
 * Stops the work as it makes a notification, once, as a lost worker does.
 */
trait InterruptsNotifications
{
    /**
     * Runs the job, which is interrupted as it makes the given one of its notifications.
     *
     * @param  int  $number
     * @param  object  $job
     */
    private function dispatchInterrupted(int $number, object $job): void
    {
        $made = 0;

        Notification::creating(static function () use (&$made, $number): void {
            $made++;

            if ($made === $number) {
                throw new LogicException('interrupted');
            }
        });

        try {
            dispatch_sync($job);
        } catch (LogicException) {
            return;
        }

        $this->fail('The job was not interrupted.');
    }

    /**
     * How many notifications each recipient has.
     *
     * @param  list<string>  $recipientIds
     * @return list<int>
     */
    private function notificationsOfEach(array $recipientIds): array
    {
        return array_map(
            static fn (string $recipientId): int => Notification::query()->addressedTo($recipientId)->count(),
            $recipientIds,
        );
    }
}
