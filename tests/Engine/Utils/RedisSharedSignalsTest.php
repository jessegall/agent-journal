<?php

declare(strict_types=1);

namespace Tests\Engine\Utils;

use App\Engine\Utils\RedisSharedSignals;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The signals against a real Redis.
 */
#[TestSubject(RedisSharedSignals::class)]
final class RedisSharedSignalsTest extends EngineTestCase
{
    private RedisSharedSignals $signals;

    private string $key;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->signals = $this->app->make(RedisSharedSignals::class);
        $this->key = 'shared-signals-test:'.Str::random();

        $this->beforeApplicationDestroyed(fn () => Redis::connection('cache')->del($this->key));
    }

    public function test_a_signal_given_before_is_there_for_every_one_who_waits_and_goes_after_its_time(): void
    {
        $this->signals->ring($this->key, 60);

        // Each of these would wait a minute, and the test would run out of time, if the signal were used up.
        $this->signals->wait($this->key, 60);
        $this->signals->wait($this->key, 60);

        $this->assertSame(1, Redis::connection('cache')->llen($this->key));
        $this->assertGreaterThan(50, Redis::connection('cache')->ttl($this->key));
    }
}
