<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverDependencies;

use App\Support\Resolver\AbstractResolver;

/**
 * The length of one word: a resolver with a maker that other fixture resolvers use.
 *
 * @extends AbstractResolver<int>
 */
final class WordLengthResolver extends AbstractResolver
{
    private function __construct(private readonly string $word) {}

    public static function forWord(string $word): self
    {
        return self::construct(word: $word);
    }

    protected function resolveValue(): int
    {
        return strlen($this->word);
    }
}
