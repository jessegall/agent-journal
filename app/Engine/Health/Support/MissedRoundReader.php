<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\Models\HealthPoint;
use App\Engine\Machine\MachineReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\AppEnvironment;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ReportedContainer;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Collection;

/**
 * Reads whether the journal stopped measuring itself. The measures cannot say that of themselves, so it follows from the
 * time of the newest one, and from the start of the journal while there is none.
 */
final readonly class MissedRoundReader
{
    /**
     * How many seconds without a round make it an alert.
     */
    private const int LIMIT_SECONDS = 300;

    /**
     * The service that measures.
     */
    private const string SERVICE = 'background';

    /**
     * What starts the service again in a checkout of the code.
     */
    private const string START_COMMAND = 'docker compose up -d';

    /**
     * What starts it anew there while it runs and does nothing.
     */
    private const string RESTART_COMMAND = 'docker compose restart '.self::SERVICE;

    public function __construct(
        private MachineReader $machine,
        private UpdateFolder $folder,
        private AppEnvironment $environment,
        #[Config('journal.developer.source_folder')]
        private string $sourceFolder,
    ) {}

    /**
     * How the rounds stand once the last one is too long ago; none while they run, or while the journal just started.
     *
     * @param  Collection<int, HealthPoint>  $recent  the points of the last rounds
     * @return Option<MeasureState>
     */
    public function read(Collection $recent): Option
    {
        $last = self::lastRound($recent);

        if ($last->filter(self::isRecent(...))->isDefined()) {
            return new None();
        }

        $started = $this->machine->startedAt();

        if ($started->filter(self::isRecent(...))->isDefined()) {
            return new None();
        }

        return $last->orElse($started)->map($this->stateSince(...));
    }

    /**
     * When something was measured last; none before the first round. The older points are only read once there is no
     * recent one.
     *
     * @param  Collection<int, HealthPoint>  $recent
     * @return Option<CarbonImmutable>
     */
    private static function lastRound(Collection $recent): Option
    {
        return self::newestAmong($recent)
            ->map(static fn (HealthPoint $point): CarbonImmutable => $point->measured_at->toImmutable());
    }

    /**
     * The newest of the points, or the newest there ever was when none is recent.
     *
     * @param  Collection<int, HealthPoint>  $recent
     * @return Option<HealthPoint>
     */
    private static function newestAmong(Collection $recent): Option
    {
        if ($recent->isEmpty()) {
            return HealthPoint::query()->newestFirst()->limit(1)->option();
        }

        return Option::fromValue($recent->sortBy('measured_at')->last());
    }

    /**
     * Whether the time is not too long ago for a round.
     */
    private static function isRecent(CarbonImmutable $time): bool
    {
        return $time->isAfter(CarbonImmutable::now()->subSeconds(self::LIMIT_SECONDS));
    }

    /**
     * The rounds as a measure over its limit since the time.
     */
    private function stateSince(CarbonImmutable $since): MeasureState
    {
        $silence = $since->diffInSeconds(CarbonImmutable::now());
        $reading = new HealthReading(HealthMeasure::Rounds, $silence, self::LIMIT_SECONDS, [$this->cause()]);
        $point = HealthPoint::standingSince($reading, $since);

        return new MeasureState($point, HealthStatus::Over, new None(), new None(), $point->causesFound());
    }

    /**
     * What is wrong with the service that measures, and what repairs it.
     */
    private function cause(): HealthCauseData
    {
        if ($this->isServiceRunning()) {
            return $this->causeOf(
                __('core.engine.health.cause.service_stuck', ['service' => self::SERVICE]),
                __('core.engine.health.cause.on'),
                self::RESTART_COMMAND,
            );
        }

        return $this->causeOf(
            __('core.engine.health.cause.service_off', ['service' => self::SERVICE]),
            __('core.engine.health.cause.off'),
            self::START_COMMAND,
        );
    }

    /**
     * The cause with what repairs it: the command in a checkout of the code, and Update now where an updater reports.
     */
    private function causeOf(string $name, string $state, string $command): HealthCauseData
    {
        if ($this->environment->isDevelopment()) {
            return HealthCauseData::of($name, $state, [
                __('core.engine.health.fact.repair') => $command,
                __('core.engine.health.fact.folder') => Option::fromValue($this->sourceFolder),
            ]);
        }

        if ($this->folder->isReporting()) {
            return HealthCauseData::of($name, $state, [
                __('core.engine.health.fact.repair') => __('core.pages.settings.version.update_label'),
            ], new Some(route('settings')));
        }

        return HealthCauseData::of($name, $state);
    }

    /**
     * Whether the updater still reports the service as one that runs.
     */
    private function isServiceRunning(): bool
    {
        return $this->folder->isReporting() && array_any($this->folder->containers(), self::runsService(...));
    }

    /**
     * Whether the container runs the service that measures.
     */
    private static function runsService(ReportedContainer $container): bool
    {
        return $container->runs(self::SERVICE);
    }
}
