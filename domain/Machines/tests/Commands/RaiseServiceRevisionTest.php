<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\RaiseServiceRevision\RaiseServiceRevisionCommand;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RaiseServiceRevisionCommand::class)]
final class RaiseServiceRevisionTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_the_revision_goes_up_by_one_each_time(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $this->offerProcessLine();

        $first = MachineKeys::query()->sole()->revision;

        $this->dispatch(new RaiseServiceRevisionCommand());

        $this->assertSame($first + 1, MachineKeys::query()->sole()->revision);
    }
}
