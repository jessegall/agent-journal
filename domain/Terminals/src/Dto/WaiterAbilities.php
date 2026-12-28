<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Terminals\Enums\LineRoom;
use Domain\Terminals\Enums\WaiterHeader;
use Illuminate\Http\Request;

/**
 * What the waiter beside a driver can do, as its request says.
 */
final class WaiterAbilities extends JournalDto
{
    /**
     * @param  bool  $usesSignal  it watches a file in place of asking again and again
     * @param  bool  $takesInterrupts
     * @param  bool  $typesSettings
     * @param  LineRoom  $room
     */
    public function __construct(
        public readonly bool $usesSignal,
        public readonly bool $takesInterrupts,
        public readonly bool $typesSettings,
        public readonly LineRoom $room,
    ) {}

    /**
     * Those of the waiter that sent the request.
     */
    public static function in(Request $request): self
    {
        return new self(
            WaiterHeader::WorkSignal->in($request)->select('yes')->isDefined(),
            WaiterHeader::TakesInterrupts->in($request)->isDefined(),
            WaiterHeader::TakesSettings->in($request)->isDefined(),
            WaiterHeader::TakesWake->in($request)->map(self::roomOf(...))->getOrElse(LineRoom::Elsewhere),
        );
    }

    /**
     * Whether it takes a line with this answer.
     */
    public function hasRoomForLine(): bool
    {
        return $this->room->is(LineRoom::Free);
    }

    /**
     * Whether it can take a line, but has no room for one now.
     */
    public function isFull(): bool
    {
        return $this->room->is(LineRoom::Full);
    }

    /**
     * Whether it has to ask again soon: one with a signal only while something waits that changes no signal, as a start,
     * a stop and a line change it; one that asks for lines elsewhere while its driver works.
     */
    public function asksAgainSoon(bool $isWorking, bool $isWaitedFor): bool
    {
        if ($this->usesSignal) {
            return $isWaitedFor || $this->isFull();
        }

        return $isWorking && $this->room->is(LineRoom::Elsewhere);
    }

    /**
     * The room a waiter that takes lines answers with.
     */
    private static function roomOf(string $answer): LineRoom
    {
        if ($answer === 'yes') {
            return LineRoom::Free;
        }

        return LineRoom::Full;
    }
}
