<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Jobs\CompareEachPublication;
use App\Engine\Publishing\Listeners\CompareChange;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Bus;

#[ListenerTest(CompareChange::class)]
final class CompareChangeTest extends EngineTestCase
{
    public function test_a_change_queues_the_comparison_of_every_publication(): void
    {
        Bus::fake();

        $this->app->make(CompareChange::class)->handle(new FileChangesRecorded('run', $this->actor()->actorId(), 'inbox:chat'));

        Bus::assertDispatched(CompareEachPublication::class);
    }
}
