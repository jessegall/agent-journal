<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Jobs\ExchangeWithHost;
use Domain\JournalLinks\Support\JournalJoiner;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\JournalPair;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExchangeWithHost::class)]
final class ExchangeWithHostTest extends EngineTestCase
{
    use JournalPair;
    use SeedsJournalLinks;

    public function test_the_worker_and_its_lock_outlast_an_exchange(): void
    {
        $job = new ExchangeWithHost('link');
        $longestExchange = 30 + 2 * (10 + 40) + 8;

        $this->assertSame('long', $job->connection);
        $this->assertGreaterThan($longestExchange, $job->timeout);

        $this->assertGreaterThan($job->timeout, config('queue.connections.long.retry_after'));
        $this->assertGreaterThan($job->timeout, $job->middleware()[0]->expiresAfter);
    }

    public function test_a_second_worker_does_nothing_while_the_link_is_locked(): void
    {
        $this->actor();
        $code = LinkSecret::make();
        $this->invite($this->newActor(), $code);
        $link = $this->app->make(JournalJoiner::class)->join(JoinJournalData::new($this->linkOf($code)));
        $cache = $this->app->make(CacheManager::class);
        $job = new ExchangeWithHost($link->id);
        $lock = $cache->lock($job->middleware()[0]->getLockKey($job), 180);

        $this->assertTrue($lock->get());
        Http::fake();

        try {
            Queue::connection('sync')->push($job);

            Http::assertNothingSent();
        } finally {
            $lock->release();
        }
    }
}
