<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\RunOutcome\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Processes\RunPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The id of the run the outcome page names.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class OutcomeRunIdDataResolver extends PageDataResolver
{
    public function __construct(private readonly RunPageRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->runId();
    }
}
