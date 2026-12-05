<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use Carbon\CarbonImmutable;
use Domain\Chat\Enums\RunPresentation;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

final class ProcessCardResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly CarbonImmutable|null $firstVisibleAt,
        public readonly RunPresentation|null $presentation,
        public readonly int $revision,
    ) {}
}
