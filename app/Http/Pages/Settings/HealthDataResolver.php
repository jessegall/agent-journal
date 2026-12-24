<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\HealthStateReader;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\Option;
use App\Http\Data\Health\HealthData;
use App\Http\Data\Health\HealthMeasureGroupData;
use App\Http\Data\Health\SolvedAlertData;
use App\Http\Health\HealthMeasureBuilder;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * Every measure of the journal's health by its state, for the Health section.
 *
 * @implements PageResolver<HealthData>
 */
final readonly class HealthDataResolver implements PageResolver
{
    /**
     * How many solved alerts the section shows.
     */
    private const int SOLVED_LIMIT = 10;

    public function __construct(private HealthStateReader $states, private HealthMeasureBuilder $measures) {}

    /**
     * The measures in groups, the worst state first, and the alerts that are over.
     */
    #[Override]
    public function resolve(): HealthData
    {
        $states = $this->states->read();
        $solved = HealthAlert::query()->solved()->newestFirst()->limit(self::SOLVED_LIMIT)->get();
        $isWell = array_all($states, static fn (MeasureState $state): bool => $state->state->is(HealthStatus::Fine));
        $measuredAt = Option::fromValue(array_first($states))->map(self::measuredAt(...));

        return HealthData::from([
            'measuredAt' => $measuredAt,
            'isWell' => $isWell,
            'groups' => $this->groupsOf($states),
            'solved' => SolvedAlertData::collect($solved->all()),
        ]);
    }

    /**
     * The measures by their state, a state without any left out.
     *
     * @param  list<MeasureState>  $states
     * @return list<HealthMeasureGroupData>
     */
    private function groupsOf(array $states): array
    {
        $groups = [];

        foreach (HealthStatus::cases() as $state) {
            $leading = array_filter($states, static fn (MeasureState $measure): bool => $measure->leadsAs($state));

            if ($leading !== []) {
                $groups[] = $this->groupOf($state, $leading, $states);
            }
        }

        return $groups;
    }

    /**
     * The measures of one state, each with what is part of its alert after it.
     *
     * @param  HealthStatus  $state
     * @param  array<int, MeasureState>  $leading
     * @param  list<MeasureState>  $states
     * @return HealthMeasureGroupData
     */
    private function groupOf(HealthStatus $state, array $leading, array $states): HealthMeasureGroupData
    {
        $shown = [];

        foreach ($leading as $lead) {
            array_push($shown, $lead, ...$lead->ledAmong($states));
        }

        $measures = array_map($this->measures->measureOf(...), $shown);

        return HealthMeasureGroupData::from([
            'state' => $state,
            'label' => $state->label(),
            'count' => count($leading),
            'measures' => $measures,
        ]);
    }

    /**
     * When the measure was read last, as an ISO 8601 time.
     */
    private static function measuredAt(MeasureState $state): string
    {
        return $state->point->measured_at->toIso8601String();
    }
}
