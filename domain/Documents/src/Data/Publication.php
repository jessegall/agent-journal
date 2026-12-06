<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Actors\ActorReference;
use Domain\Documents\Enums\AttentionStatus;

final readonly class Publication
{
    public function __construct(
        public string $id,
        public string $number,
        public PublicationText $publicationText,
        public ActorReference $creator,
        public AttentionStatus $attention,
    ) {}
}
