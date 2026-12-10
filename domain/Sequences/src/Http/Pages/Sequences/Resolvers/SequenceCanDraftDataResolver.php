<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Deprecated\Http\Navigation\Contracts\DraftBuilderRegistry;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether an agent can draft a new sequence after asking a few questions.
 *
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class SequenceCanDraftDataResolver extends PageDataResolver
{
    public function __construct(private readonly DraftBuilderRegistry $builders) {}

    protected function resolveValue(): bool
    {
        return $this->builders->offersGuided('sequence');
    }
}
