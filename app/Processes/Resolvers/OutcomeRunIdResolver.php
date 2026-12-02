<?php

declare(strict_types=1);

namespace App\Processes\Resolvers;

use App\Http\Requests\Processes\RunOutcomeRequest;
use App\Resolvers\Resolver;

/**
 * The id of the run the outcome page names.
 *
 * @extends Resolver<string>
 */
final class OutcomeRunIdResolver extends Resolver
{
    public function __construct(private readonly RunOutcomeRequest $request) {}

    public function resolve(): string
    {
        return $this->request->runId();
    }
}
