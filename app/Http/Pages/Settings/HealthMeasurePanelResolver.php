<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\HealthStateReader;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Commands\RestartDocker\RestartDockerCommand;
use App\Engine\Updates\DockerMemoryFolder;
use App\Engine\Updates\Dto\DockerResize;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\Health\DockerRestartData;
use App\Http\Data\Health\HealthAlertItemData;
use App\Http\Data\Health\HealthMeasurePanelData;
use App\Http\Data\Health\HealthRelatedData;
use App\Http\Health\HealthActionAddress;
use App\Http\Health\HealthMeasureBuilder;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingHealthRequest;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The measure the address names, for the panel beside the Health section.
 *
 * @implements PageResolver<HealthMeasurePanelData>
 */
final readonly class HealthMeasurePanelResolver implements PageResolver
{
    /**
     * The room the chart keeps above the highest value and the limit.
     */
    private const float TOP_MARGIN = 1.2;

    public function __construct(
        private HealthStateReader $states,
        private HealthMeasureBuilder $measures,
        private SettingHealthRequest $request,
        private DockerMemoryFolder $docker,
    ) {}

    /**
     * The measure with its line, its causes and the measures of the same alert; not found while it is not measured.
     */
    #[Override]
    public function resolve(): HealthMeasurePanelData
    {
        $states = $this->states->read();
        $open = self::stateOf($this->request->measure(), $states)->getOrThrow(new NotFoundHttpException());

        $measure = $this->measures->measureOf($open);
        $points = array_map(floatval(...), $measure->points);
        $leading = $open->leadingAlert();

        $ignoreHref = $leading->filterNot(self::isIgnored(...))->map(HealthActionAddress::ignore(...));
        $resumeHref = $leading->filter(self::isIgnored(...))->map(HealthActionAddress::resume(...));

        return HealthMeasurePanelData::builder()
            ->measure($measure)
            ->valueOfTotal(HealthAlertItemData::fromMeasureState($open)->valueOfTotal)
            ->top(self::topOf($open, $points))
            ->pointValues(array_map($open->measure()->unit()->write(...), $points))
            ->sharePoints($this->measures->sharesOf($open))
            ->causes($open->causes)
            ->lead(self::leadOf($open, $states))
            ->slowed(HealthRelatedData::collect(self::slowedBy($open, $states)))
            ->ignoreHref($ignoreHref)
            ->resumeHref($resumeHref)
            ->restart($this->restartOf($open))
            ->build();
    }

    /**
     * The restart of Docker, offered while its priority is over its limit and no restart runs yet; only where the journal
     * can restart it.
     *
     * @param  MeasureState  $open
     * @return Option<DockerRestartData>
     */
    private function restartOf(MeasureState $open): Option
    {
        $isLowPriority = $open->measure()->is(HealthMeasure::DockerPriority) && $open->state->is(HealthStatus::Over);
        $isRestarting = $this->docker->resize()->filter(static fn (DockerResize $resize): bool => $resize->isRunning());

        return Option::when(
            $isLowPriority && $this->docker->canResizeDocker() && $isRestarting->isEmpty(),
            fn (): DockerRestartData => DockerRestartData::from([
                'href' => ReaderActionAddress::withoutRecord(RestartDockerCommand::class),
                'projects' => $this->docker->projects(),
            ]),
        );
    }

    /**
     * Where the chart ends: at the most there is of it, or else above the highest point and the limit.
     *
     * @param  MeasureState  $open
     * @param  list<float>  $points
     * @return float
     */
    private static function topOf(MeasureState $open, array $points): float
    {
        $highest = max(1, $open->point->limit, ...$points);

        return (float) $open->point->total->getOrElse($highest * self::TOP_MARGIN);
    }

    /**
     * Whether the alert is kept quiet.
     */
    private static function isIgnored(HealthAlert $alert): bool
    {
        return $alert->isIgnored();
    }

    /**
     * The measure whose alert this one is part of; none for one that stands alone.
     *
     * @param  MeasureState  $open
     * @param  list<MeasureState>  $states
     * @return Option<HealthRelatedData>
     */
    private static function leadOf(MeasureState $open, array $states): Option
    {
        foreach ($open->lead->flatMap(self::stateOf(?, $states)) as $lead) {
            return new Some(HealthRelatedData::ofLead($lead));
        }

        return new None();
    }

    /**
     * The measures of the same alert that got worse by it. A second journal is what it comes from, so it stands with the
     * causes.
     *
     * @param  MeasureState  $open
     * @param  list<MeasureState>  $states
     * @return list<MeasureState>
     */
    private static function slowedBy(MeasureState $open, array $states): array
    {
        $second = HealthMeasure::SecondJournal;

        $led = $open->ledAmong($states);

        return array_values(
            array_filter($led, static fn (MeasureState $state): bool => $state->measure()->isNot($second)),
        );
    }

    /**
     * How the measure stands; none while it is not measured.
     *
     * @param  HealthMeasure  $measure
     * @param  list<MeasureState>  $states
     * @return Option<MeasureState>
     */
    private static function stateOf(HealthMeasure $measure, array $states): Option
    {
        $found = array_find($states, static fn (MeasureState $state): bool => $state->measure()->is($measure));

        return Option::fromValue($found);
    }
}
