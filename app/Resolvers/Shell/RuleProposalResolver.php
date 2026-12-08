<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Shell\Concerns\RuleProposalResolverIdeSupport;
use App\Resolvers\Shell\Scopes\RuleProposalResolverScopes;
use App\Shell\Models\RuleProposal;
use App\Support\Resolver\ModelResolver;

/**
 * The RuleProposal records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RuleProposal>
 */
class RuleProposalResolver extends ModelResolver
{
    use RuleProposalResolverIdeSupport;
    use RuleProposalResolverScopes;
}
