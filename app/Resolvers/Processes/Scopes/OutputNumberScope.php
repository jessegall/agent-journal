<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Scopes;

use App\Models\Support\JournalBuilder;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Exception;

/**
 * Keeps the run holding the output of the number its source names, the number of what the method is handed when it
 * names none; a number no run of the caller holds is refused as OutputNumberUnknown.
 */
final readonly class OutputNumberScope implements RefusingSourcedScope
{
    use RestrictsBySourceValue;

    public function predicate(): string
    {
        return 'holdingOutputNumbered';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'int');
    }

    public function missing(ResolverContext $context): Exception
    {
        $number = $this->sourceValue($context, 'int')->get();

        return OutputNumberUnknown::number($number);
    }

    protected static function conventionalPath(): string
    {
        return 'number';
    }
}
