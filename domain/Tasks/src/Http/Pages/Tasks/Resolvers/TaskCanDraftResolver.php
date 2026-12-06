<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Navigation\Contracts\DraftBuilders;
use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether an agent can plan a new task after asking a few questions.
 *
 * @extends Resolver<bool>
 */
#[Scoped]
final class TaskCanDraftResolver extends Resolver
{
    public function __construct(private readonly DraftBuilders $builders) {}

    protected function resolveValue(): bool
    {
        return $this->builders->offersGuided('task');
    }
}
