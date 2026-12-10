<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use Carbon\CarbonImmutable;
use Domain\Integrations\Enums\GithubHandoverStatus;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A GitHub CLI handover as it leaves its model: whose it is, where it stands and until when it waits, never its code.
 *
 * @deprecated
 */
#[TypeScript]
final class GithubHandoverResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly GithubHandoverStatus $status,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
