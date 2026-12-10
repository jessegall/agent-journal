<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Storage;

use App\Deprecated\States\Dtos\WorkReference;
use App\Deprecated\States\Engine\Enums\NoSubject;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\Support\References\WorkOccurrence;
use Carbon\CarbonImmutable;

/**
 * A frame as it is stored: its id, the type and subject its state is rebuilt as, whether it is the bottom, the version
 * it was stored in, and the server time it entered the stack.
 *
 * @deprecated
 */
final readonly class FrameRecord
{
    /**
     * @param  array<string, mixed>  $values  the state's own values, none for a state that keeps none
     */
    public function __construct(
        public string $id,
        public string $typeKey,
        public SubjectReference|NoSubject $subject,
        public bool $isBottom,
        public int $schemaVersion,
        public CarbonImmutable $enteredAt,
        public array $values = [],
    ) {}

    /**
     * The same frame, kept as it was but no longer the bottom of its stack.
     */
    public function aboveTheBottom(): self
    {
        return clone ($this, ['isBottom' => false]);
    }

    public function isSameOccurrenceAs(self $other): bool
    {
        return $this->id === $other->id
            && $this->schemaVersion === $other->schemaVersion
            && $this->enteredAt->equalTo($other->enteredAt)
            && $this->typeKey === $other->typeKey
            && $this->subject == $other->subject;
    }

    /**
     * Whether the frame's state does the work named: its type about the same subject, whatever its occurrence.
     */
    public function isForWork(WorkReference $work): bool
    {
        return $this->workReference()->key === $work->key;
    }

    /**
     * The work the frame's state does, by its type and subject.
     */
    public function workReference(): WorkReference
    {
        $work = WorkOccurrence::of($this->typeKey, $this->subject);

        $reference = $work->lockKey().'/'.$work->occurrenceNumber();

        return new WorkReference($reference);
    }

    /**
     * Whether both hold the same values of their state.
     */
    public function hasSameValuesAs(self $other): bool
    {
        return self::orderedValues($this->values) === self::orderedValues($other->values);
    }

    /**
     * JSON objects can change key order when stored. Lists keep their order and values keep their types.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private static function orderedValues(array $values): array
    {
        if (! self::hasListValues($values)) {
            ksort($values, SORT_STRING);
        }

        foreach ($values as $key => $value) {
            if (self::isNestedValue($value)) {
                $values[$key] = self::orderedValues($value);
            }
        }

        return $values;
    }

    /**
     * The frame named in words with the version it was stored in, for a message.
     */
    public function description(): string
    {
        return "The frame {$this->id} of {$this->typeKey} is stored in version {$this->schemaVersion}";
    }

    /** @param  array<array-key, mixed>  $values */
    private static function hasListValues(array $values): bool
    {
        return (bool) (array_is_list($values));
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $value */
    private static function isNestedValue(mixed $value): bool
    {
        return is_array($value);
    }
}
