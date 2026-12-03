<?php

declare(strict_types=1);

namespace App\Http\Requests\Log\Resources;

use App\Http\Models\RequestLogEntry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Http\Requests\Log\Data\RequestHeaderData;
use App\Http\Requests\Log\Data\RequestLogRowData;

/**
 * One request of the log opened whole: its row, the headers and payload it came with, the answer it got and what it
 * read, with every secret already masked and each cut body marked as cut.
 */
#[TypeScript]
final class RequestLogEntryData extends Resource
{
    /**
     * @param  list<RequestHeaderData>  $requestHeaders
     */
    public function __construct(
        public readonly RequestLogRowData $row,
        #[DataCollectionOf(RequestHeaderData::class)]
        public readonly array $requestHeaders,
        public readonly string|null $requestBody,
        public readonly bool $isRequestBodyCut,
        public readonly string|null $responseContentType,
        public readonly string|null $responseBody,
        public readonly bool $isResponseBodyCut,
        public readonly int $queriesRun,
        public readonly int $modelsLoaded,
        public readonly string $maskedMark,
    ) {}

    public static function fromRequestLogEntry(RequestLogEntry $entry, string $maskedMark): self
    {
        return self::from([
            'row' => $entry,
            'requestHeaders' => $entry->request_headers->all(),
            'requestBody' => $entry->request_body,
            'isRequestBodyCut' => $entry->is_request_body_cut,
            'responseContentType' => $entry->response_content_type,
            'responseBody' => $entry->response_body,
            'isResponseBodyCut' => $entry->is_response_body_cut,
            'queriesRun' => $entry->queries_run,
            'modelsLoaded' => $entry->models_loaded,
            'maskedMark' => $maskedMark,
        ]);
    }
}
