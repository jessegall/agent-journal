<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Jobs\ExchangeWithHost;
use Domain\JournalLinks\Support\HostExchanger;
use Domain\JournalLinks\Support\JournalJoiner;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\JournalPair;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Http;
use Mockery;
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

        $lock = Mockery::mock(Lock::class);
        $lock->shouldReceive('get')->once()->andReturnFalse();
        $lock->shouldNotReceive('release');

        $cache = Mockery::mock(CacheManager::class);
        $cache->shouldReceive('lock')->once()
            ->with('journal-link:link:exchange', Mockery::on(fn (int $seconds): bool => $seconds > $job->timeout))
            ->andReturn($lock);

        $job->handle($this->app->make(HostExchanger::class), $cache);
    }

    public function test_a_second_worker_does_nothing_while_the_link_is_locked(): void
    {
        $this->actor();
        $code = LinkSecret::make();
        $this->invite($this->newActor(), $code);
        $data = JoinJournalData::new($this->linkOf($code));
        $link = $this->app->make(JournalJoiner::class)->join($data);
        $cache = $this->app->make(CacheManager::class);
        $lock = $cache->lock("journal-link:{$link->id}:exchange", 180);

        $this->assertTrue($lock->get());
        Http::fake();

        try {
            new ExchangeWithHost($link->id)->handle($this->app->make(HostExchanger::class), $cache);
            Http::assertNothingSent();
        } finally {
            $lock->release();
        }
    }
}
