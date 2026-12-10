<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ExpireShares;

use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\ShareExpiry;

/**
 * The sharing supervisor expires, oldest first, at most 100 shares and proposals whose deadline has passed, and says
 * whether more are waiting.
 *
 * @extends SharingCommand<ShareExpiry>
 *
 * @deprecated
 */
final readonly class ExpireSharesCommand extends SharingCommand
{
}
