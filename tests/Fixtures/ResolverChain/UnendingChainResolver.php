<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverChain;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * A chain whose last link is a closure, not a resolver class: ResolverChainTest shows it is refused.
 *
 * @extends AbstractResolver<int>
 */
final class UnendingChainResolver extends AbstractResolver
{
    private function __construct(
        #[Resolver(factory: [WordResolver::class, self::lengthOf(...)])]
        private readonly WordLengthResolver $lengthResolver,
    ) {}

    public static function forWord(string $word): self
    {
        return self::construct(word: $word);
    }

    protected function resolveValue(): int
    {
        return $this->lengthResolver->resolve();
    }

    private static function lengthOf(string $word): int
    {
        return strlen($word);
    }
}
