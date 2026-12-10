<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use App\Actors\ActorReference;
use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class Publication extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $number,
        public readonly PublicationText $publicationText,
        public readonly ActorReference $creator,
        public readonly AttentionStatus $attention,
    ) {}
}
