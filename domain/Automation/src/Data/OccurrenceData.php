<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Bus\Data\ChainData;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Automation\Enums\RunCause;

/**
 * One moment an automation may run for: the one key it has, its time, the version of the automation it was
 * picked from, what set it off and the chain that led to it.
 */
final class OccurrenceData extends JournalData
{
    /**
     * @param  string  $key
     * @param  CarbonImmutable  $scheduledAt
     * @param  int  $version
     * @param  RunCause  $cause
     * @param  Option<ChainData>  $chain  earlier steps of the work that led here
     * @param  Option<string>  $subject  the record that changed, when the occurrence names one
     * @param  Option<string>  $checkOutput  the output that started this run
     * @param  bool  $manualCheck  whether a person requested the check
     */
    public function __construct(
        public readonly string $key,
        public readonly CarbonImmutable $scheduledAt,
        public readonly int $version,
        public readonly RunCause $cause,
        public readonly Option $chain = new None(),
        public readonly Option $subject = new None(),
        public readonly Option $checkOutput = new None(),
        public readonly bool $manualCheck = false,
    ) {}

    /**
     * The time an automation of the version was to run at.
     */
    public static function ofTime(CarbonImmutable $scheduledAt, int $version): self
    {
        $moment = $scheduledAt->utc()->toIso8601ZuluString();

        return self::from([
            'key' => "time:{$moment}",
            'scheduledAt' => $scheduledAt,
            'version' => $version,
            'cause' => RunCause::Time,
        ]);
    }

    /**
     * The request of a user to run now, one for each key.
     *
     * @param  string  $requestKey
     * @param  int  $version
     * @param  Option<ChainData>  $chain
     * @return self
     */
    public static function ofRequest(string $requestKey, int $version, Option $chain = new None()): self
    {
        return new self("now:{$requestKey}", CarbonImmutable::now(), $version, RunCause::RunNow, $chain);
    }

    /**
     * What happened, for an automation of the version that waits for it.
     */
    public static function ofEvent(EventRouteData $route, int $version, RunCause $cause = RunCause::Said): self
    {
        return new self(
            $route->key,
            $route->happenedAt,
            $version,
            $cause,
            $route->chain,
            $route->subject,
        );
    }

    /**
     * Something that happens to an agent, for an automation of the version that waits for it.
     *
     * @param  string  $key
     * @param  int  $version
     * @param  Option<ChainData>  $chain
     * @return self
     */
    public static function ofMoment(string $key, int $version, Option $chain = new None()): self
    {
        return new self($key, CarbonImmutable::now(), $version, RunCause::Event, $chain);
    }

    /**
     * The same moment as the end of the chain that led to it, which has one key however long it goes on.
     */
    public function asEndOf(ChainData $chain): self
    {
        return self::from([
            'key' => "chain:{$chain->root}",
            'scheduledAt' => $this->scheduledAt,
            'version' => $this->version,
            'cause' => $this->cause,
            'chain' => $this->chain,
        ]);
    }
}
