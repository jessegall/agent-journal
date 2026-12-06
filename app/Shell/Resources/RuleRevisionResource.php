<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Shell\Data\RuleScope;
use App\Shell\Resources\Concerns\IncludesRuleScope;
use App\Actors\Concerns\IncludesApprover;
use App\Data\Concerns\HydratesComputedModelValue;
use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule revision as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class RuleRevisionResource extends Resource
{
    use IncludesRuleScope;
    use IncludesApprover;
    use HydratesComputedModelValue;
    use IncludesAuthorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly RuleScope $scope,
        #[Ulid]
        public readonly string $ruleId,
        public readonly int $revision,
        #[Ulid]
        public readonly string $ruleProposalRevisionId,
        #[Hidden]
        public readonly ActorReference $author,
        #[Hidden]
        public readonly ActorReference $approver,
        public readonly CarbonImmutable $approvedAt,
    ) {}
}
