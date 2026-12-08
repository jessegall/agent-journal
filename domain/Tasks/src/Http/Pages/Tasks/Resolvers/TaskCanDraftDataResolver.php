<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Navigation\Contracts\DraftBuilderRegistry;
use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether an agent can plan a new task after asking a few questions.
 *
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class TaskCanDraftDataResolver extends PageDataResolver
{
    public function __construct(private readonly DraftBuilderRegistry $builders) {}

    protected function resolveValue(): bool
    {
        return $this->builders->offersGuided('task');
    }
}
