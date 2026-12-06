<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Sequences\Http\Requests\NewSequenceRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The id of the sequence the Sequences page's address names, or none.
 *
 * @extends Resolver<string|null>
 */
#[Scoped]
final class SequenceIdResolver extends Resolver
{
    public function __construct(private readonly NewSequenceRequest $request) {}

    protected function resolveValue(): string|null
    {
        return $this->request->sequenceId();
    }
}
