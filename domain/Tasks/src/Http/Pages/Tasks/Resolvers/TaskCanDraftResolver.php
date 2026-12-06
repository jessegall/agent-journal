<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Navigation\Contracts\DraftBuilders;
use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether an agent can plan a new task after asking a few questions.
 *
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class TaskCanDraftResolver extends PageDataResolver
{
    public function __construct(private readonly DraftBuilders $builders) {}

    protected function resolveValue(): bool
    {
        return $this->builders->offersGuided('task');
    }
}
