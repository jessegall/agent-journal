<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule proposal revision as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class RuleProposalRevisionResource extends Resource
{
    use IncludesAuthorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $ruleProposalId,
        public readonly int $revision,
        public readonly string $evidence,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
