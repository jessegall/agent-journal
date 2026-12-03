<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Http\Navigation\Contracts\DraftProducers;
use App\Http\Pages\Resolver;

/**
 * Whether an agent can draft a new sequence after asking a few questions.
 *
 * @extends Resolver<bool>
 */
final class SequenceDraftOfferResolver extends Resolver
{
    public function __construct(private readonly DraftProducers $producers) {}

    public function resolve(): bool
    {
        return $this->producers->offersGuided('sequence');
    }
}
