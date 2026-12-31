<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Support;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Support\HandedInReports;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HandedInReports::class)]
final class HandedInReportsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_it_names_who_handed_in_a_report_since_the_time(): void
    {
        $this->actor();
        $writer = $this->agentActor();
        $other = $this->agentActor();
        $before = now()->toImmutable();
        $data = HandInReportData::new('Routes', 'They work.', 'All of them.');

        $this->asActor($writer, fn (): mixed => $this->dispatch(new HandInReportCommand($data)));

        $source = new HandedInReports();
        $since = [$writer->actorId() => $before, $other->actorId() => $before];

        $this->assertSame([$writer->actorId()], $source->actorIdsWithReport($since));
        $this->assertSame([], $source->actorIdsWithReport([$writer->actorId() => $before->addHour()]));
    }
}
