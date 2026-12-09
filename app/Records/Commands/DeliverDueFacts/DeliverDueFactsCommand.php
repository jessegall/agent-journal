<?php

declare(strict_types=1);

namespace App\Records\Commands\DeliverDueFacts;

use App\Bus\Attributes\HandledBy;
use App\Records\RecordCommand;

/**
 * Hands the durable deliveries that are due over again: new ones a commit could not hand over, retries, and claims
 * that ran out. Only the scheduler runs it, every minute.
 *
 * @extends RecordCommand<null>
 */
#[HandledBy(DeliverDueFactsHandler::class)]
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
