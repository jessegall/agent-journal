<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Actors\ActorReference;
use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Data;

final class Publication extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $number,
        public readonly PublicationText $publicationText,
        public readonly ActorReference $creator,
        public readonly AttentionStatus $attention,
    ) {}
}
