<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\ContextWindowStore;
use App\Engine\Sessions\SessionSettings;
use Illuminate\Contracts\Cache\Repository;
use Mockery;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(ContextWindowStore::class)]
final class ContextWindowStoreTest extends EngineTestCase
{
    public function test_a_size_the_cache_gives_back_as_text_is_read_as_a_number(): void
    {
        $cache = Mockery::mock(Repository::class);

        $cache->shouldReceive('get')->andReturn('200000');

        $store = new ContextWindowStore($cache);
        $settings = new SessionSettings(StreamJsonDriver::class, 'account', Model::Haiku, Effort::Low, '/work', 'chat');

        $this->assertSame(200_000, $store->windowFor($settings)->get());
    }
}
