<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Jobs\CompareEachPublication;
use App\Engine\Publishing\Listeners\CompareChange;
use App\Engine\Sessions\Events\FileChangesRecorded;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(CompareChange::class)]
final class CompareChangeTest extends EngineTestCase
{
    public function test_a_change_queues_the_comparison_of_every_publication(): void
    {
        Bus::fake();

        $actorId = $this->actor()->actorId();

        $changes = new FileChangesRecorded('run', $actorId, 'inbox:chat', $actorId);
        $this->app->make(CompareChange::class)->handle($changes);

        Bus::assertDispatched(CompareEachPublication::class);
    }
}
