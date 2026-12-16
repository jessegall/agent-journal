<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The container that writes in a folder, and the actor whose agent runs in it.
 */
final class DockerWriter extends JournalDto
{
    public function __construct(
        #[ExternalId('Docker')]
        public readonly string $containerId,
        #[Ulid]
        public readonly string $actorId,
    ) {}
}
