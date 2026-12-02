<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Navigation\Contracts\DraftProducers;
use App\Resolvers\Resolver;

/**
 * Whether an agent can draft a new document after asking a few questions.
 *
 * @extends Resolver<bool>
 */
final class DocumentDraftOfferResolver extends Resolver
{
    public function __construct(private readonly DraftProducers $producers) {}

    public function resolve(): bool
    {
        return $this->producers->offersGuided('document');
    }
}
