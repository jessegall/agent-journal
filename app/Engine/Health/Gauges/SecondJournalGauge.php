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
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * Reads which other complete journals run on the machine, and how many of them were left behind, such as one an agent
 * started to try something. A journal somebody runs beside this one is named, and is no fault.
 */
final readonly class SecondJournalGauge implements HealthGauge
{
    /**
     * No journal may be left behind.
     */
    private const int LIMIT = 0;

    public function __construct(
        private UpdateFolder $folder,
        #[Config('journal.copies_folder')]
        private string $copiesFolder,
    ) {}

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

        $left = array_filter($journals, $this->isLeftBehind(...));

        $causes = array_map(self::causeOf(...), $journals);

        return new HealthReading(HealthMeasure::SecondJournal, count($left), self::LIMIT, $causes);
    }

    /**
     * Whether an agent started the journal, and nobody stopped it since.
     */
    private function isLeftBehind(SecondJournal $journal): bool
    {
        return $journal->isLeftBehind($this->copiesFolder);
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
