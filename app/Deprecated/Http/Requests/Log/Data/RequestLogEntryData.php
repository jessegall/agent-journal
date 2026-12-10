<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Data;

use App\Deprecated\Http\Models\RequestLogEntry;
use App\Deprecated\Http\Resources\RequestLogEntryResource;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Requests\Log\Data\RequestLogListItemData;
use App\Deprecated\Http\Requests\Log\Data\RequestHeaderData;

/**
 * One request of the log opened whole: its row, the headers and payload it came with, the answer it got and what it
 * read, with every secret already masked and each cut body marked as cut.
 *
 * @deprecated
 */
#[TypeScript]
final class RequestLogEntryData extends Data
{
    #[Computed]
    public string|null $requestBody {
        get => $this->entry->requestBody;
    }

    #[Computed]
    public bool $isRequestBodyCut {
        get => $this->entry->isRequestBodyCut;
    }

    #[Computed]
    public string|null $responseContentType {
        get => $this->entry->responseContentType;
    }

    #[Computed]
    public string|null $responseBody {
        get => $this->entry->responseBody;
    }

    #[Computed]
    public bool $isResponseBodyCut {
        get => $this->entry->isResponseBodyCut;
    }

    #[Computed]
    public int $queriesRun {
        get => $this->entry->queriesRun;
    }

    #[Computed]
    public int $modelsLoaded {
        get => $this->entry->modelsLoaded;
    }

    /**
     * @param  list<RequestHeaderData>  $requestHeaders
     */
    public function __construct(
        public readonly RequestLogListItemData $item,
        #[DataCollectionOf(RequestHeaderData::class)]
        public readonly array $requestHeaders,
        #[Hidden]
        public readonly RequestLogEntryResource $entry,
        public readonly string $maskedMark,
    ) {}

    public static function fromRequestLogEntry(RequestLogEntry $entry, string $maskedMark): self
    {
        $record = $entry->asResource();

        return self::from([
            'item' => $record->listItem,
            'entry' => $record,
            'requestHeaders' => $entry->request_headers->all(),
            'maskedMark' => $maskedMark,
        ]);
    }
}
