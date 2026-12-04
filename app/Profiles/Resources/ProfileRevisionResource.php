<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use App\Messages\Enums\ReaderAction;
use App\Profiles\Enums\ModelTier;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile revision as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileRevisionResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        public readonly int $revision,
        public readonly string|null $instructions,
        public readonly ModelTier $preferredTier,
        public readonly ReaderAction|null $messageWork,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly CarbonImmutable $createdAt,
        public readonly string|null $label = null,
        public readonly string|null $description = null,
    ) {}
}
