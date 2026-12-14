<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The files the journal gives one agent.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentPublicationResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
    ) {}
}
