<?php

declare(strict_types=1);

namespace App\Support\Storage;

use App\States\Data\WorkReference;
use App\States\RootState;
use App\States\StateTypes;
use App\Support\Storage\Exceptions\InvalidBottomState;
use App\Support\Ticks\TickingTypes;
use Carbon\CarbonImmutable;

/**
 * The frames of one stack as they are stored, bottom first.
 */
final readonly class FrameRecords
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

            if ($entered === null || $frame->enteredAt->lessThan($entered)) {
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

        if (count($others) !== count($this->records)) {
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
    public function holdTicking(TickingTypes $ticking): bool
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
     * @throws InvalidBottomState unless the first frame, and only the first, is the profile bottom state
     */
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
     * The frames with these put right above the bottom, in their order, every other frame kept as it was.
     *
     * @param  list<FrameRecord>  $records
     */
    public function withAboveBottom(array $records): self
    {
        return new self([...array_slice($this->records, 0, 1), ...$records, ...array_slice($this->records, 1)]);
    }

    public function checkBottom(): void
    {
        $first = $this->records[0] ?? null;

        if ($first === null || ! $first->isBottom) {
            throw InvalidBottomState::missing();
        }

        if ($first->typeKey !== StateTypes::keyOf(RootState::class)) {
            throw InvalidBottomState::ofAnotherType($first->typeKey);
        }

        foreach (array_slice($this->records, 1) as $record) {
            if ($record->isBottom) {
                throw InvalidBottomState::repeated($record->id);
            }
        }
    }
}
