<?php

declare(strict_types=1);

namespace App\Api\Processes;

use App\Api\Attributes\Endpoint;
use App\Api\Attributes\InPath;
use App\Api\Contracts\Domains\ApiPayload;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\OutputStream;
use Spatie\LaravelData\Attributes\FromRouteParameterProperty;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * Reads a part's whole stream; the read is recorded as evidence read.
 *
 * @implements ApiPayload<OutputBytes>
 */
#[Endpoint('processes/runs/{processRun}/output/bytes', 'POST', OutputBytes::class, ApiEffect::Read)]
final class ReadOutputBytesPayload extends Data implements ApiPayload
{
    /**
     * The most bytes one read answers.
     */
    public const int BYTE_LIMIT = 1_048_576;

    public function __construct(
        #[InPath, FromRouteParameterProperty('processRun', 'id')]
        public readonly string $processRun,
        #[Min(0)]
        public readonly int $part = 0,
        public readonly OutputStream $stream = OutputStream::Stdout,
        // The range to read: from this byte, at most this many bytes, so no read puts the whole stream together.
        #[Min(0)]
        public readonly int $from = 0,
        #[Min(1), Max(self::BYTE_LIMIT)]
        public readonly int $length = self::BYTE_LIMIT,
    ) {}
}
