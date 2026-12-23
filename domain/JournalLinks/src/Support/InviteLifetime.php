<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;

/**
 * How long a new invite works, as the setting says: an hour at least and a week at most.
 */
final readonly class InviteLifetime
{
    /**
     * The setting with the hours an invite works.
     */
    public const string HOURS = 'journal_links.invite_hours';

    /**
     * The hours an invite works until somebody changes the setting.
     */
    public const int DEFAULT_HOURS = 24;

    /**
     * The most hours an invite works.
     */
    private const int MOST_HOURS = 168;

    public function __construct(private Settings $settings) {}

    /**
     * When an invite made now stops working.
     */
    public function end(): CarbonImmutable
    {
        $hours = min(self::MOST_HOURS, max(1, $this->settings->numberOf(self::HOURS)));

        return CarbonImmutable::now()->addHours($hours);
    }
}
