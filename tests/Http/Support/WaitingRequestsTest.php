<?php

declare(strict_types=1);

namespace Tests\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Support\WaitingRequests;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WaitingRequests::class)]
final class WaitingRequestsTest extends EngineTestCase
{
    public function test_two_requests_wait_at_a_time_and_the_next_one_goes_on_without_waiting(): void
    {
        $waiting = $this->app->make(WaitingRequests::class);
        $third = static fn (): Option => $waiting->run(static fn (): string => 'waited');

        $whileTwoWait = $waiting->run(static fn (): Option => $waiting->run($third)->get())->get();

        $this->assertInstanceOf(None::class, $whileTwoWait);
        $this->assertSame('waited', $third()->get());
    }
}
