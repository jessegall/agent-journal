<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverDependencies;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Uses one word's resolver through its constructor, which passes, and makes another inside resolveValue(), which is
 * found.
 *
 * @extends AbstractResolver<int>
 */
final class SentenceLengthResolver extends AbstractResolver
{
    private function __construct(
        #[Resolver(factory: self::firstWordResolverOf(...))] private readonly WordLengthResolver $firstWordResolver,
    ) {}

    public static function forFirstWord(string $firstWord): self
    {
        return self::construct(firstWord: $firstWord);
    }

    protected function resolveValue(): int
    {
        return $this->firstWordResolver->resolve() + WordLengthResolver::forWord('end')->resolve();
    }

    private static function firstWordResolverOf(string $firstWord): WordLengthResolver
    {
        return WordLengthResolver::forWord($firstWord);
    }
}
