<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Support\Resolver\Delegates\ModelResolverDelegate;
use Illuminate\Database\Eloquent\Builder;

/**
 * The question keys as a subquery for notification receipt cleanup.
 *
 * @extends ModelResolverDelegate<Builder>
 */
final class QuestionKeysResolver extends ModelResolverDelegate
{
    protected function resolveValue(): Builder
    {
        return $this->query()->keys();
    }
}
