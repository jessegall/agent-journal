<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Http\Navigation\Contracts\DraftBuilders;
use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether an agent can draft a new sequence after asking a few questions.
 *
 * @extends Resolver<bool>
 */
#[Scoped]
final class SequenceCanDraftResolver extends Resolver
{
    public function __construct(private readonly DraftBuilders $builders) {}

    protected function resolveValue(): bool
    {
        return $this->builders->offersGuided('sequence');
    }
}
