<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ExpireReceipts;

use App\Deprecated\Shell\ShellCommand;

/**
 * Expires the oldest command receipts past their retention, at most the limit in one pass: each keeps only its key,
 * so the key stays refused until PruneModels removes the receipt. Only the scheduler runs it, every minute.
 *
 * @extends ShellCommand<null>
 *
 * @deprecated
 */
final readonly class ExpireReceiptsCommand extends ShellCommand
{
    /**
     * The most receipts one pass expires.
     */
    public const int BATCH_LIMIT = 200;

    public function __construct(
        public int $limit = self::BATCH_LIMIT,
    ) {}
}
