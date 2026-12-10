<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Broadcasting\PrivateChannel;

/**
 * The private channel of one signed-in person, which the browser tab joins and every live change is sent on.
 */
final readonly class ViewerChannel
{
    public const string PATTERN = 'journal.user.{userId}';

    private const string PREFIX = 'journal.user.';

    /**
     * The channel of the person with this id.
     */
    public static function of(string $userId): PrivateChannel
    {
        return new PrivateChannel(self::PREFIX.$userId);
    }
}
