<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverChain;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The length of a word read through a chain, and of the same word shouted through a chain with a closure between.
 *
 * @extends AbstractResolver<array{plain: int, shouted: int}>
 */
final class SentenceLengthResolver extends AbstractResolver
{
    private function __construct(
        #[Resolver(factory: [WordResolver::class, WordLengthResolver::class])]
        private readonly WordLengthResolver $plainResolver,
        #[Resolver(factory: [WordResolver::class, self::shoutedOf(...), WordLengthResolver::class])]
        private readonly WordLengthResolver $shoutedResolver,
    ) {}

    public static function forWord(string $word): self
    {
        return self::construct(word: $word);
    }

    /**
     * @return array{plain: int, shouted: int}
     */
    protected function resolveValue(): array
    {
        return ['plain' => $this->plainResolver->resolve(), 'shouted' => $this->shoutedResolver->resolve()];
    }

    private static function shoutedOf(string $word): string
    {
        return $word.'!!';
    }
}
