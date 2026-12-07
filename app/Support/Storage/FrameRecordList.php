<?php

declare(strict_types=1);

namespace App\Support\Storage;

use App\States\Dtos\WorkReference;
use App\States\RootState;
use App\States\StateTypeCatalogue;
use App\Support\Storage\Exceptions\InvalidBottomState;
use App\Support\Ticks\TickingTypeList;
use Carbon\CarbonImmutable;

/**
 * The frames of one stack as they are stored, bottom first.
 */
final readonly class FrameRecordList
{
    /**
     * @param  list<FrameRecord>  $records
     */
    public function __construct(private array $records) {}

    /**
     * @return list<FrameRecord>
     */
    public function all(): array
    {
        return $this->records;
    }

    public function entryFor(WorkReference $work): CarbonImmutable|null
    {
        $entered = null;

        foreach ($this->records as $frame) {
            if (! $frame->isForWork($work)) {
                continue;
            }

            if ($this->hasEarlierEntryTime($entered, $frame)) {
                $entered = $frame->enteredAt;
            }
        }

        return $entered;
    }

    /**
     * Whether every frame holds the same state values as its counterpart in the other list, frame for frame.
     */
    public function hasSameValuesAs(self $other): bool
    {
        $others = $other->all();

        if ($this->hasDifferentFrameCount($others)) {
            return false;
        }

        return array_all(
            $this->records,
            fn (FrameRecord $record, int $position) => $record->hasSameValuesAs($others[$position]),
        );
    }

    /**
     * Whether a frame of one of the state types is among them.
     *
     * @param  list<string>  $typeKeys
     */
    public function holdAnyOf(array $typeKeys): bool
    {
        return array_any(
            $this->records,
            fn (FrameRecord $record) => in_array($record->typeKey, $typeKeys, true),
        );
    }

    /**
     * Whether a frame of a ticking state type is among these frames.
     */
    public function holdTicking(TickingTypeList $ticking): bool
    {
        foreach ($this->records as $record) {
            if ($ticking->contains($record->typeKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the first frame is the stack's bottom and of the type.
     */
    public function hasBottomOf(string $typeKey): bool
    {
        $first = $this->records[0] ?? null;

        return $first !== null && $first->isBottom && $first->typeKey === $typeKey;
    }

    /**
     * The frames with the root under them as the stack's bottom, and the frame that was the bottom kept as it was,
     * its id, values and place, only no longer the bottom.
     */
    public function withRootBelow(FrameRecord $root): self
    {
        $above = array_map(
            fn (FrameRecord $record) => $record->isBottom ? $record->aboveTheBottom() : $record,
            $this->records,
        );

        return new self([$root, ...$above]);
    }

    /**
     * @throws InvalidBottomState unless the first frame, and only the first, is the profile bottom state
     */
    public function assertBottom(): void
    {
        $first = $this->records[0] ?? null;

        if ($this->hasNoBottom($first)) {
            throw InvalidBottomState::missing();
        }

        if ($this->hasWrongRootType($first)) {
            throw InvalidBottomState::ofAnotherType($first->typeKey);
        }

        foreach (array_slice($this->records, 1) as $record) {
            if ($this->isBottomFrame($record)) {
                throw InvalidBottomState::repeated($record->id);
            }
        }
    }

    /** @phpstan-assert-if-false !=null $entered */
    private function hasEarlierEntryTime(
        \Carbon\CarbonImmutable|null $entered,
        \App\Support\Storage\FrameRecord $frame,
    ): bool
    {
        return $entered === null || $frame->enteredAt->lessThan($entered);
    }

    /** @param  array<array-key, mixed>  $others */
    private function hasDifferentFrameCount(array $others): bool
    {
        return count($others) !== count($this->records);
    }

    /** @phpstan-assert-if-false !=null $first */
    private function hasNoBottom(\App\Support\Storage\FrameRecord|null $first = null): bool
    {
        return $first === null || ! $first->isBottom;
    }

    private function hasWrongRootType(\App\Support\Storage\FrameRecord $first): bool
    {
        return $first->typeKey !== StateTypeCatalogue::keyOf(RootState::class);
    }

    private function isBottomFrame(\App\Support\Storage\FrameRecord $record): bool
    {
        return (bool) ($record->isBottom);
    }
}
