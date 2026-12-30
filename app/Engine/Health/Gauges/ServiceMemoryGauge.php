<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\SharedFileReader;
use App\Engine\Updates\UpdateFolder;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Number;
use Override;

/**
 * Shows the services whose memory report exceeded the installed limit.
 */
final readonly class ServiceMemoryGauge implements HealthGauge
{
    public function __construct(
        private SharedFileReader $files,
        #[Config('journal.updates.folder')]
        private string $folder,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $path = "{$this->folder}/".UpdateFolder::REPORTS.'/service-memory.json';

        return $this->files->textOf($path)->flatMap($this->readingOf(...));
    }

    /**
     * Gives one alert for the services reported above their idle or peak threshold.
     *
     * @param  string  $source  the words of the memory report
     * @return Option<HealthReading>
     */
    private function readingOf(string $source): Option
    {
        $report = json_decode($source, true);

        if (! is_array($report) || ! is_array($report['overLimit'] ?? false)) {
            return new None();
        }

        $causes = [];

        foreach ($report['overLimit'] as $entry) {
            if (! is_array($entry) || ! is_string($entry['service'] ?? false) || ! is_string($entry['role'] ?? false)) {
                continue;
            }

            $causes[] = HealthCauseData::of($entry['service'], $entry['role'], [
                __('core.engine.health.fact.service_idle_memory') => $this->memoryFact($entry['idleBytes'] ?? false),
                __('core.engine.health.fact.service_peak_memory') => $this->memoryFact($entry['peakBytes'] ?? false),
                __('core.engine.health.fact.service_memory_limit') => $this->memoryFact($entry['limitBytes'] ?? false),
            ]);
        }

        $reading = new HealthReading(HealthMeasure::ServiceMemory, count($causes), 0, $causes);

        return new Some($reading);
    }

    /**
     * Formats a reported byte count. A missing sample has no fact.
     *
     * @param  mixed  $value  the byte count the report holds
     * @return Option<string>
     */
    private function memoryFact(mixed $value): Option
    {
        if (! is_int($value)) {
            return new None();
        }

        return new Some(Number::fileSize($value, precision: 1));
    }
}
