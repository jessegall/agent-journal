<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Http\Components\Text\Enums\BadgeTone;
use App\Processes\Enums\Tone;
use App\Records\Values\RecordStanding;

/**
 * Where a task stands: open until an agent starts it, then started, blocked, finished or cancelled.
 */
enum TaskStatus: string
{
    case Open = 'open';
    case Started = 'started';
    case Blocked = 'blocked';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    /**
     * The state as a task's short card shows it.
     */
    public function standing(): RecordStanding
    {
        return match ($this) {
            self::Open => new RecordStanding('Open', Tone::Neutral),
            self::Started => new RecordStanding('Working', Tone::Note),
            self::Blocked => new RecordStanding('Blocked', Tone::Warn),
            self::Finished => new RecordStanding('Done', Tone::Good),
            self::Cancelled => new RecordStanding('Cancelled', Tone::Muted),
        };
    }

    /**
     * The word a task's short card names the state by.
     */
    public function standingWord(): string
    {
        return $this->standing()->word;
    }

    /**
     * The word and tone a declared layout badge shows for this state.
     *
     * @return array{string, BadgeTone}
     */
    public function badge(): array
    {
        return match ($this) {
            self::Open => [
                'Open',
                BadgeTone::Waiting,
            ],
            self::Started => [
                'Working',
                BadgeTone::Busy,
            ],
            self::Blocked => [
                'Blocked',
                BadgeTone::Warn,
            ],
            self::Finished => [
                'Done',
                BadgeTone::Good,
            ],
            self::Cancelled => [
                'Cancelled',
                BadgeTone::Quiet,
            ],
        };
    }

    /**
     * Whether the task's work is over: finished or cancelled.
     */
    public function hasEnded(): bool
    {
        return match ($this) {
            self::Finished, self::Cancelled => true,
            self::Open, self::Started, self::Blocked => false,
        };
    }

    /**
     * Whether a task in this state holds its phase's checks back: open or started, not blocked or ended.
     */
    public function isHoldingChecks(): bool
    {
        return match ($this) {
            self::Open, self::Started => true,
            self::Blocked, self::Finished, self::Cancelled => false,
        };
    }

    /**
     * The states whose work is not over: every state that has not ended.
     *
     * @return list<self>
     */
    public static function unfinished(): array
    {
        return array_values(array_filter(self::cases(), fn (self $state) => ! $state->hasEnded()));
    }
}
