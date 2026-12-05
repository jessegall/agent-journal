<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Navigation\Contracts\DraftBuilders;
use App\Http\Pages\Resolver;

/**
 * Whether an agent can plan a new task after asking a few questions.
 *
 * @extends Resolver<bool>
 */
final class TaskCanDraftResolver extends Resolver
{
    public function __construct(private readonly DraftBuilders $builders) {}

    public function resolve(): bool
    {
        return $this->builders->offersGuided('task');
    }
}
