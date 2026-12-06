<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Enums\RequestStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A shell request as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShellRequestResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $operation,
        public readonly string $sourceExcerpt,
        public readonly string $sourceLine,
        public readonly string $workingFolder,
        public readonly RequestPauseReason $pauseReason,
        public readonly RequestStatus $status,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
