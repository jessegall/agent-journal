<?php

declare(strict_types=1);

namespace App\Support\Data;

use App\Assignments\Exceptions\InvalidRecordIds;
use App\Support\OrderedRecordIds;
use Spatie\LaravelData\Data;

/**
 * Which candidates an auto-assignment draws from: its candidates key, the record it is about when the candidates needs one, and the
 * record ids it lists, each once and at most 1,000. The candidates's factory checks the rest of its shape.
 */
final class CandidatesReference extends Data
{
    /**
     * @param  list<string>  $recordIds
     *
     * @throws InvalidRecordIds
     */
    public function __construct(
        public readonly string $type,
        public readonly RecordIdentity|null $target,
        public readonly array $recordIds,
    ) {
        new OrderedRecordIds($recordIds);
    }

    /**
     * Whether the other reference names the same candidates, target and ids in the same order.
     */
    public function isSameAs(self $other): bool
    {
        $isSameTarget = $this->isSameTarget($other);

        return $this->type === $other->type && $isSameTarget && $this->recordIds === $other->recordIds;
    }

    private function isSameTarget(CandidatesReference $other): bool
    {
        if ($this->target === null) {
            return $other->target === null;
        }

        return $other->target !== null && $this->target->isSameAs($other->target);
    }
}
