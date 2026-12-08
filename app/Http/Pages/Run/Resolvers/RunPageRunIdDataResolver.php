<?php

declare(strict_types=1);

namespace App\Http\Pages\Run\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Processes\RunPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The id of the run the run page names.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class RunPageRunIdDataResolver extends PageDataResolver
{
    public function __construct(private readonly RunPageRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->runId();
    }
}
