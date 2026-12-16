<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One request the journal served, as the panel beside the request log shows it, with the labels of its details.
 */
#[TypeScript]
final class RequestLogEntryPanelData extends JournalData
{
    public function __construct(
        public readonly RequestLogEntryResource $entry,
        public readonly string $methodLabel,
        public readonly string $pathLabel,
        public readonly string $statusLabel,
        public readonly string $durationLabel,
        public readonly string $timeLabel,
    ) {}
}
