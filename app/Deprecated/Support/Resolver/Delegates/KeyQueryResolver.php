<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Delegates;

use App\Deprecated\Models\Support\JournalBuilder;
use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;

/**
 * Selects the scoped record keys as a subquery for another query.
 *
 * @extends ModelResolverDelegate<JournalBuilder<covariant Model>>
 *
 * @deprecated
 */
final class KeyQueryResolver extends ModelResolverDelegate
{
    /**
     * @return JournalBuilder<covariant Model>
     */
    protected function resolveValue(): JournalBuilder
    {
        return $this->query()->reorder()->keys();
    }
}
