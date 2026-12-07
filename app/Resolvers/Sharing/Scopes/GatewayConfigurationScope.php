<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Exception;

/**
 * Keeps the enabled gateway configuration its source names, or the enabled default when it names none; a missing one
 * is refused as an unavailable gateway.
 */
final readonly class GatewayConfigurationScope implements RefusingSourcedScope
{
    use RestrictsBySourceValue;

    public function predicate(): string
    {
        return 'enabled';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $chosen = $this->sourceValue($context, 'string');

        if ($chosen->isEmpty()) {
            $query->scopes(['enabled', 'markedDefault']);

            return;
        }

        $query->scopes(['enabled'])->whereKey($chosen->get());
    }

    public function missing(ResolverContext $context): Exception
    {
        $chosen = $this->sourceValue($context, 'string');

        return $chosen->map(ShareGatewayUnavailable::forConfiguration(...))->getOrCall(ShareGatewayUnavailable::noDefault(...));
    }

    protected static function conventionalPath(): string
    {
        return 'chosenGatewayId';
    }
}
