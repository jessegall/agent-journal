<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Actors\Contracts\Actor;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RecordSettlement;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\RecordSettlementResolver;

/**
 * Settles a document or a report for a reason and keeps the settlement in its history, once: the same reason again
 * changes nothing. Who may settle is decided before.
 */
final readonly class RecordSettler
{
    public function settle(Document|Report $record, Actor $actor, string $reason, int|null $revisionNumber = null): bool
    {
        $trimmed = trim($reason);

        $last = RecordSettlementResolver::onRecord($record::linkType(), $record->id)->optional()->resolve();

        if (! $record->settle($trimmed, $last)) {
            return false;
        }

        RecordSettlement::create($record::linkType(), $record->id, $actor, $trimmed, $revisionNumber);

        return true;
    }
}
