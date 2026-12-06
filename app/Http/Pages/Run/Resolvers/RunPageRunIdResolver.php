<?php

declare(strict_types=1);

namespace App\Http\Pages\Run\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\RunPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The id of the run the run page names.
 *
 * @extends Resolver<string>
 */
#[Scoped]
final class RunPageRunIdResolver extends Resolver
{
    public function __construct(private readonly RunPageRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->runId();
    }
}
