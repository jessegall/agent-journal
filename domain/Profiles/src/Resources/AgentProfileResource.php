<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An agent of a profile as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentProfileResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        #[Ulid]
        public readonly string $actorId,
    ) {}
}
