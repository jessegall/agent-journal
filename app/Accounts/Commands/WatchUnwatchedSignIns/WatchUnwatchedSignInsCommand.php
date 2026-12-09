<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchUnwatchedSignIns;

use App\Accounts\AccountCommand;
use App\Bus\Attributes\HandledBy;

/**
 * The schedule watches again every live sign-in no one has seen for a minute, such as after a restart.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(WatchUnwatchedSignInsHandler::class)]
final readonly class WatchUnwatchedSignInsCommand extends AccountCommand
{
    /**
     * The most sign-ins one pass watches again.
     */
    public const int BATCH_LIMIT = 100;

    public function __construct(
        public int $limit = self::BATCH_LIMIT,
    ) {}
}
