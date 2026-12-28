<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\TerminalRequestCounter;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalRequestCounter::class)]
final class TerminalRequestCounterTest extends EngineTestCase
{
    public function test_the_counts_of_all_terminals_come_from_one_read_and_those_without_requests_are_left_out(): void
    {
        $this->travelTo('2026-12-24 01:00:10');

        $cache = new class(new ArrayStore()) extends Repository
        {
            public int $reads = 0;

            #[Override]
            public function many(array $keys): array
            {
                $this->reads++;

                return parent::many($keys);
            }

            #[Override]
            public function get($key, $default = null): mixed
            {
                $this->reads++;

                return parent::get($key, $default);
            }
        };

        $counter = new TerminalRequestCounter($cache);

        $counter->count('one');
        $counter->count('three');
        $counter->count('three');

        $this->travel(1)->minutes();

        $this->assertSame(['one' => 1, 'three' => 2], $counter->requestsOf(['one', 'two', 'three']));
        $this->assertSame(1, $cache->reads);
    }

    public function test_a_request_counted_beside_the_first_of_a_minute_is_kept(): void
    {
        $this->travelTo('2026-12-24 01:00:10');

        $cache = new class(new ArrayStore()) extends Repository
        {
            #[Override]
            public function touch($key, $ttl): bool
            {
                // Another worker counts right after the first one did.
                $this->increment($key);

                return parent::touch($key, $ttl);
            }
        };

        $counter = new TerminalRequestCounter($cache);

        $counter->count('one');

        $this->travel(1)->minutes();

        $this->assertSame(['one' => 2], $counter->requestsOf(['one']));

        $this->assertNotContains(0, array_column($cache->getStore()->all(), 'expiresAt'));
    }
}
