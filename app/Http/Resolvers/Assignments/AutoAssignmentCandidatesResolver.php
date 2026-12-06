<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Assignments;

use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Data\CandidatesDefinitionData;
use App\Http\Pages\Resolver;
use App\Http\Requests\Assignments\AutoAssignmentCandidatesRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The candidates an automatic assignment of the requested record type may draw from.
 *
 * @extends Resolver<list<CandidatesDefinitionData>>
 */
#[Scoped]
final class AutoAssignmentCandidatesResolver extends Resolver
{
    public function __construct(
        private readonly AutoAssignmentCandidatesRequest $request,
        private readonly AssignmentProviders $providers,
    ) {}

    /**
     * @return list<CandidatesDefinitionData>
     */
    protected function resolveValue(): array
    {
        $definitions = $this->providers->candidates($this->request->assignableType());

        return array_map(CandidatesDefinitionData::of(...), $definitions);
    }
}
