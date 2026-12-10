<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent tool call as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class AgentToolCallResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $tool,
        public readonly string $arguments,
        #[MapInputName('answer')]
        public readonly string $result,
        public readonly string $outcome,
        public readonly int $milliseconds,
        public readonly CarbonImmutable $createdAt,
        public readonly CarbonImmutable $updatedAt,
    ) {}
}
