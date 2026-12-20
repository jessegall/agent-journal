<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * A request the journal served: how it was made, what it answered and how long it took.
 */
final class RecordServedRequestData extends CommandData
{
    /**
     * @param  string  $method
     * @param  string  $path
     * @param  int  $status
     * @param  int  $durationMs
     * @param  Option<string>  $requestHeaders
     * @param  Option<string>  $requestBody
     * @param  Option<string>  $responseHeaders
     * @param  Option<string>  $responseBody
     */
    public function __construct(
        #[Max(8)]
        public readonly string $method,
        #[Max(512)]
        public readonly string $path,
        #[Min(100), Max(599)]
        public readonly int $status,
        #[Min(0)]
        public readonly int $durationMs,
        public readonly Option $requestHeaders,
        public readonly Option $requestBody,
        public readonly Option $responseHeaders,
        public readonly Option $responseBody,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $method
     * @param  string  $path
     * @param  int  $status
     * @param  int  $durationMs
     * @param  string|Option<string>|null  $requestHeaders
     * @param  string|Option<string>|null  $requestBody
     * @param  string|Option<string>|null  $responseHeaders
     * @param  string|Option<string>|null  $responseBody
     * @return static
     */
    public static function new(
        string $method,
        string $path,
        int $status,
        int $durationMs,
        string|Option|null $requestHeaders = null,
        string|Option|null $requestBody = null,
        string|Option|null $responseHeaders = null,
        string|Option|null $responseBody = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
