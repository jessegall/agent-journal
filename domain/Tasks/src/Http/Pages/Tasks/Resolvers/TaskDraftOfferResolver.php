<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Navigation\Contracts\DraftProducers;
use App\Http\Pages\Resolver;

/**
 * Whether an agent can plan a new task after asking a few questions.
 *
 * @extends Resolver<bool>
 */
final class TaskDraftOfferResolver extends Resolver
{
    public function __construct(private readonly DraftProducers $producers) {}

    public function resolve(): bool
    {
        return $this->producers->offersGuided('task');
    }
}
