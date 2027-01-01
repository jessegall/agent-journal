<?php

declare(strict_types=1);

namespace Domain\Demos\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A one-time code of a demo, as other code reads it; its secret and session stay out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DemoTicketResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $demoId,
        public readonly string $actorId,
        public readonly string $sessionId,
        public readonly string $digest,
        public readonly int $runNumber,
        public readonly string $journalOrigin,
        public readonly string $doorOrigin,
        public readonly CarbonImmutable $expiresAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
