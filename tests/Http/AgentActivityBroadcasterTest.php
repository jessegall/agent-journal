<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Health\Dto\ActivityShare;
use App\Engine\Health\Events\AgentActivityRecorded;
use App\Engine\Options\Some;
use App\Http\Live\AgentActivityBroadcaster;
use App\Http\Live\AgentActivityShown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentActivityBroadcaster::class)]
final class AgentActivityBroadcasterTest extends EngineTestCase
{
    public function test_each_viewer_gets_the_rows_they_may_see_and_a_machine_its_own(): void
    {
        $owner = $this->actingOwner()->actorId();
        $user = $this->actor()->actorId();
        $agent = (string) Str::ulid();
        $machine = (string) Str::ulid();

        Event::fake([AgentActivityShown::class]);

        $this->app->make(AgentActivityBroadcaster::class)->handle(new AgentActivityRecorded([
            new ActivityShare($agent, 2),
            new ActivityShare($agent, 5, new Some($user), new Some($machine)),
        ]));

        $sent = Event::dispatched(AgentActivityShown::class)->map(
            static fn (array $event): array => [
                $event[0]->viewerIds[0],
                $event[0]->subject,
                $event[0]->rows[0]->starts->get(),
            ],
        )->values()->all();

        $this->assertEqualsCanonicalizing([[$owner, 'health', 2], [$user, 'health', 5], [$user, $machine, 5]], $sent);
    }
}
