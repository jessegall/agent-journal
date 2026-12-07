<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Agents\Enums\ModelTier;
use App\Messages\Enums\ReaderAction;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile revision as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileRevisionResource extends Resource
{
    use IncludesAuthorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        public readonly int $revision,
        public readonly string|null $instructions,
        public readonly ModelTier $preferredTier,
        public readonly ReaderAction|null $messageWork,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly CarbonImmutable $createdAt,
        public readonly string|null $label = null,
        public readonly string|null $description = null,
    ) {}
}
