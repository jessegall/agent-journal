<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonImmutable;

/**
 * The day a key stops working.
 */
final class KeyEnd extends JournalDto
{
    private const string DAY_FORMAT = 'D MMM YYYY';

    private function __construct(private readonly CarbonImmutable $day) {}

    /**
     * The end on the day, written as year, month and day.
     */
    public static function on(string $day): self
    {
        return new self(CarbonImmutable::parse($day));
    }

    /**
     * The day as a user reads it, and whether it is still to come.
     */
    public function line(): string
    {
        $day = $this->day->isoFormat(self::DAY_FORMAT);

        if ($this->day->isPast()) {
            return __('integrations.key_end.ended', ['day' => $day]);
        }

        return __('integrations.key_end.ends', ['day' => $day]);
    }

    /**
     * What a notification about the key of the account is called.
     */
    public function titleFor(string $account): string
    {
        if ($this->day->isPast()) {
            return __('integrations.key_end.title_ended', ['account' => $account]);
        }

        return __('integrations.key_end.title_ends', ['account' => $account]);
    }
}
