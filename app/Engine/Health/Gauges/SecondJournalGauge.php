<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\SecondJournal;
use Override;

/**
 * Reads how many other complete journals run on the machine, such as one that was started to try something and stayed.
 */
final readonly class SecondJournalGauge implements HealthGauge
{
    /**
     * No other journal may run.
     */
    private const int LIMIT = 0;

    public function __construct(private UpdateFolder $folder) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        return Option::when($this->folder->isReporting(), $this->reading(...));
    }

    /**
     * The other journals, each with its folder and how long it runs.
     */
    private function reading(): HealthReading
    {
        $journals = $this->folder->secondJournals();

        $causes = array_map(self::causeOf(...), $journals);

        return new HealthReading(HealthMeasure::SecondJournal, count($journals), self::LIMIT, $causes);
    }

    /**
     * The journal, with its name in Docker.
     */
    private static function causeOf(SecondJournal $journal): HealthCauseData
    {
        return HealthCauseData::of(HealthMeasure::SecondJournal->label(), $journal->name, [
            __('core.engine.health.fact.folder') => $journal->folder,
            __('core.engine.health.fact.running') => $journal->runningFor,
        ]);
    }
}
