<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverChain;

use App\Support\Resolver\AbstractResolver;

/**
 * One word, counting how often it is read: the first link of the chains ResolverChainTest builds.
 *
 * @extends AbstractResolver<string>
 */
final class WordResolver extends AbstractResolver
{
    public static int $reads = 0;

    private function __construct(private readonly string $word) {}

    protected function resolveValue(): string
    {
        self::$reads++;

        return $this->word;
    }
}
