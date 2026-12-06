<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverChain;

use App\Support\Resolver\AbstractResolver;

/**
 * The length of a word: the last link of the chains ResolverChainTest builds, made from the word before it.
 *
 * @extends AbstractResolver<int>
 */
final class WordLengthResolver extends AbstractResolver
{
    private function __construct(private readonly string $word) {}

    protected function resolveValue(): int
    {
        return strlen($this->word);
    }
}
