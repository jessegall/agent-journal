<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\WatchUnwatchedSignIns;

use App\Deprecated\Accounts\AccountCommand;

/**
 * The schedule watches again every live sign-in no one has seen for a minute, such as after a restart.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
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
