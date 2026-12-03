<?php

declare(strict_types=1);

namespace App\Http\Pages\RunOutcome\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\RunPageRequest;

/**
 * The id of the run the outcome page names.
 *
 * @extends Resolver<string>
 */
final class OutcomeRunIdResolver extends Resolver
{
    public function __construct(private readonly RunPageRequest $request) {}

    public function resolve(): string
    {
        return $this->request->runId();
    }
}
