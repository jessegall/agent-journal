<?php

declare(strict_types=1);

namespace Tests\Http\Live;

use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Enums\HealthMeasure;
use App\Http\Live\HealthSummaryBroadcaster;
use App\Http\Live\HealthSummaryShown;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[ListenerTest(HealthSummaryBroadcaster::class)]
final class HealthSummaryBroadcasterTest extends EngineTestCase
{
    use RecordsHealth;

    public function test_an_alert_is_sent_whole_to_the_owners_alone_and_so_is_its_end(): void
    {
        $owner = $this->actingOwner();

        $this->newActor();

        Event::fake([HealthSummaryShown::class]);

        $this->showAlert(HealthMeasure::Queue, 120, new HealthCauseData('Search', '110'));

        $shown = $this->newest();

        $this->assertSame([$owner->actorId()], $shown->userIds);
        $this->assertSame('HealthSummaryShown', $shown->broadcastAs());

        $alert = $shown->broadcastWith()['summary']['alerts'][0];

        $this->assertSame(HealthMeasure::Queue->alertTitle(), $alert['title']);
        $this->assertSame(['120', 'Search'], [$alert['value'], $alert['cause']]);

        $this->measure(HealthMeasure::Queue, 3);

        $summary = $this->newest()->broadcastWith()['summary'];

        $this->assertSame([], $summary['alerts']);
        $this->assertSame(HealthMeasure::Queue->alertTitle(), $summary['solved']['title']);
    }

    /**
     * The broadcast that was sent last.
     */
    private function newest(): HealthSummaryShown
    {
        return Event::dispatched(HealthSummaryShown::class)->last()[0];
    }
}
