<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Broadcasting\PrivateChannel;

/**
 * The private channel of one signed-in user, which the browser tab joins and every live change is sent on.
 */
final readonly class ViewerChannel
{
    /**
     * The pattern.
     */
    public const string PATTERN = 'journal.user.{userId}';

    /**
     * The prefix.
     */
    private const string PREFIX = 'journal.user.';

    /**
     * The channel of the user with this id.
     */
    public static function of(string $userId): PrivateChannel
    {
        return new PrivateChannel(self::PREFIX.$userId);
    }
}
