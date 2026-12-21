<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A request the journal served, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class RequestLogEntryResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $actorId
     * @param  string  $method
     * @param  string  $path
     * @param  int  $status
     * @param  int  $durationMs
     * @param  Carbon  $createdAt
     * @param  Option<string>  $requestHeaders
     * @param  Option<string>  $requestBody
     * @param  Option<string>  $responseHeaders
     * @param  Option<string>  $responseBody
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $actorId,
        public readonly string $method,
        public readonly string $path,
        public readonly int $status,
        public readonly int $durationMs,
        public readonly Carbon $createdAt,
        public readonly Option $requestHeaders,
        public readonly Option $requestBody,
        public readonly Option $responseHeaders,
        public readonly Option $responseBody,
    ) {}
}
