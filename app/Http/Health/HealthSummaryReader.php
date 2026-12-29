<?php

declare(strict_types=1);

namespace App\Http\Health;

use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\HealthStateReader;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Http\Data\Health\HealthAlertItemData;
use App\Http\Data\Health\HealthSummaryData;
use App\Http\Data\Health\SolvedAlertData;
use Carbon\CarbonImmutable;

/**
 * Reads what every page shows an owner of the journal's health.
 */
final readonly class HealthSummaryReader
{
    /**
     * How long an alert counts as solved a moment ago, in seconds.
     */
    private const int SOLVED_SECONDS = 15;

    public function __construct(private HealthStateReader $states, private Settings $settings) {}

    /**
     * The summary as it is now.
     */
    public function read(): HealthSummaryData
    {
        $states = $this->states->read();

        return HealthSummaryData::from([
            'alerts' => self::itemsIn(HealthStatus::Over, $states),
            'near' => self::itemsIn(HealthStatus::Near, $states),
            'solved' => self::solvedLately(),
            'href' => route('settings.health', absolute: false),
            'hasBar' => $this->settings->isOn(HealthAlert::SHOWN_ABOVE_PAGES),
        ]);
    }

    /**
     * The alert that was solved a moment ago; none without one, or when it was kept quiet.
     *
     * @return Option<SolvedAlertData>
     */
    private static function solvedLately(): Option
    {
        $since = CarbonImmutable::now()->subSeconds(self::SOLVED_SECONDS);

        return HealthAlert::query()->solvedSince($since)->newestFirst()->limit(1)->option()
            ->filterNot(static fn (HealthAlert $alert): bool => $alert->isIgnored())
            ->map(SolvedAlertData::from(...));
    }

    /**
     * The measures that stand alone in the state.
     *
     * @param  HealthStatus  $state
     * @param  list<MeasureState>  $states
     * @return list<HealthAlertItemData>
     */
    private static function itemsIn(HealthStatus $state, array $states): array
    {
        $leading = array_filter($states, static fn (MeasureState $measure): bool => $measure->leadsAs($state));

        return array_values(HealthAlertItemData::collect($leading));
    }
}
