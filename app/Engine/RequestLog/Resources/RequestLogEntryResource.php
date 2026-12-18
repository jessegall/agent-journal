<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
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
     * @param  string  $method
     * @param  string  $path
     * @param  int  $status
     * @param  int  $durationMs
     * @param  CarbonImmutable  $createdAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $method,
        public readonly string $path,
        public readonly int $status,
        public readonly int $durationMs,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
