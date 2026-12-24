<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Health\Support\FrontDoorProbe;
use App\Engine\Health\Support\ServedTimeReader;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\RequestLog\Enums\ServedRequestType;
use Override;

/**
 * Reads how long pages take: the ones opened lately, or the front door itself when that is slower.
 */
final readonly class PageGauge implements HealthGauge
{
    /**
     * How many seconds a page may take.
     */
    private const int LIMIT_SECONDS = 1;

    public function __construct(private ServedTimeReader $times, private FrontDoorProbe $door) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $door = $this->door->seconds()->getOrElse(0);
        $pages = $this->times->read(ServedRequestType::Page);

        if ($door > max($pages->seconds, self::LIMIT_SECONDS)) {
            $causes = [self::causeOfDoor($door), ...$pages->slowest];

            return new Some(new HealthReading(HealthMeasure::Pages, $door, self::LIMIT_SECONDS, $causes));
        }

        $reading = new HealthReading(HealthMeasure::Pages, $pages->seconds, self::LIMIT_SECONDS, $pages->slowest);

        return new Some($reading);
    }

    /**
     * The web app, which answers nobody in time.
     */
    private static function causeOfDoor(float $seconds): HealthCauseData
    {
        $name = __('core.engine.health.cause.web_app');

        $waited = HealthUnit::Seconds->write($seconds);

        return HealthCauseData::of($name, $waited, [], new Some(route('settings.services')));
    }
}
