<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ResolverChain;
use Tests\Fixtures\ResolverChain\SentenceLengthResolver;
use Tests\Fixtures\ResolverChain\UnendingChainResolver;
use Tests\Fixtures\ResolverChain\WordResolver;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * A chained factory makes each link from the value the link before it resolves to, reads nothing until its last link
 * is resolved, and is refused when it does not end with a resolver class.
 */
#[TestsMachinery(ResolverChain::class)]
final class ResolverChainTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        WordResolver::$reads = 0;
    }

    public function test_each_link_is_made_from_the_value_before_it(): void
    {
        $lengths = SentenceLengthResolver::forWord('chain')->resolve();

        $this->assertSame(['plain' => 5, 'shouted' => 7], $lengths);
    }

    public function test_nothing_is_read_until_the_chain_is_resolved(): void
    {
        $resolver = SentenceLengthResolver::forWord('chain');

        $this->assertSame(0, WordResolver::$reads);

        $resolver->resolve();

        $this->assertSame(2, WordResolver::$reads);
    }

    public function test_a_chain_that_does_not_end_with_a_resolver_class_is_refused(): void
    {
        $this->expectException(ResolverInjectionRefused::class);

        UnendingChainResolver::forWord('chain');
    }
}
