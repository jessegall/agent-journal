<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Sequences\Http\Requests\NewSequenceRequest;

/**
 * The id of the sequence the Sequences page's address names, or none.
 *
 * @extends Resolver<string|null>
 */
final class SequenceIdResolver extends Resolver
{
    public function __construct(private readonly NewSequenceRequest $request) {}

    public function resolve(): string|null
    {
        return $this->request->sequenceId();
    }
}
