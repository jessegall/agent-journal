<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\SystemLog\Resources\SystemLogEntryResource;
use App\Http\Data\Builders\SystemLogEntryPanelDataBuilder;
use App\Http\Enums\StateTone;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of the system log, as the panel beside the log shows it, with the labels of its details.
 */
#[Buildable]
#[TypeScript]
final class SystemLogEntryPanelData extends JournalData
{
    use SystemLogEntryPanelDataBuilder;

    #[Computed]
    public string $severity {
        get => $this->entry->severity->label();
    }

    #[Computed]
    public StateTone $severityTone {
        get => StateTone::ofSeverity($this->entry->severity);
    }

    public function __construct(
        public readonly SystemLogEntryResource $entry,
        public readonly string $severityLabel,
        public readonly string $sourceLabel,
        public readonly string $timesLabel,
        public readonly string $firstLabel,
        public readonly string $lastLabel,
        public readonly string $eachTimeLabel,
        public readonly string $exceptionLabel,
        public readonly string $fileLabel,
        public readonly string $dataLabel,
        public readonly string $traceLabel,
    ) {}
}
