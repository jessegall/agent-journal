<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

final class ProfileDraftEditResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $draftId,
        public readonly int $version,
        public readonly int $byteStart,
        public readonly string $before,
        public readonly string $after,
    ) {}
}
