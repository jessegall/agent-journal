<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One request the journal served, as the panel beside the request log shows it, with the labels of its details.
 */
#[TypeScript]
final class RequestLogEntryPanelData extends JournalData
{
    /**
     * @param  RequestLogEntryResource  $entry
     * @param  string  $methodLabel
     * @param  string  $pathLabel
     * @param  string  $statusLabel
     * @param  string  $durationLabel
     * @param  string  $timeLabel
     * @param  string  $actorLabel
     * @param  string  $noActor
     * @param  list<LabelledTextData>  $contents  what was sent and answered, with the headers of both
     * @param  Option<RequestActorData>  $actor
     */
    public function __construct(
        public readonly RequestLogEntryResource $entry,
        public readonly string $methodLabel,
        public readonly string $pathLabel,
        public readonly string $statusLabel,
        public readonly string $durationLabel,
        public readonly string $timeLabel,
        public readonly string $actorLabel,
        public readonly string $noActor,
        public readonly Option $actor,
        #[DataCollectionOf(LabelledTextData::class)]
        public readonly array $contents,
    ) {}
}
