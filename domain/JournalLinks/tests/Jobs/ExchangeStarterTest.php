<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Jobs\ExchangeStarter;
use Domain\JournalLinks\Support\JournalJoiner;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\JournalPair;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\Queue;
use Mockery;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExchangeStarter::class)]
final class ExchangeStarterTest extends EngineTestCase
{
    use JournalPair;
    use SeedsJournalLinks;

    public function test_scheduled_exchanges_go_to_the_long_queue(): void
    {
        $this->actor();
        $code = LinkSecret::make();
        $this->invite($this->newActor(), $code);
        $data = JoinJournalData::new($this->linkOf($code));
        $link = $this->app->make(JournalJoiner::class)->join($data);

        $queue = Mockery::mock(Queue::class);
        $queue->shouldReceive('bulk')->once()->withArgs(static function (array $jobs) use ($link): bool {
            if (count($jobs) !== 6) {
                return false;
            }

            foreach ($jobs as $index => $job) {
                if ($job->linkId !== $link->id || $job->delay !== $index * 10) {
                    return false;
                }
            }

            return true;
        });

        $queues = Mockery::mock(Factory::class);
        $queues->shouldReceive('connection')->once()->with('long')->andReturn($queue);

        $links = $this->app->make(LinkedJournalsCache::class);
        new ExchangeStarter()->handle($links, $queues);
    }
}
