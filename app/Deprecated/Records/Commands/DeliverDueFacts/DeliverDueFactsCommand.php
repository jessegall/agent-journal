<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\DeliverDueFacts;

use App\Deprecated\Records\RecordCommand;

/**
 * Hands the durable deliveries that are due over again: new ones a commit could not hand over, retries, and claims
 * that ran out. Only the scheduler runs it, every minute.
 *
 * @extends RecordCommand<null>
 *
 * @deprecated
 */
final readonly class DeliverDueFactsCommand extends RecordCommand
{
    /**
     * The most deliveries one pass hands over.
     */
    public const int BATCH_LIMIT = 100;

    public function __construct(
        public int $limit = self::BATCH_LIMIT,
    ) {}
}
