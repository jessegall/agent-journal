<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(StartInstallationInspectionCommand::class)]
final class StartInstallationInspectionTest extends EngineTestCase
{
    public function test_the_inspection_is_queued(): void
    {
        $this->actor();

        Bus::fake([InspectInstallationStorage::class]);

        $this->dispatch(new StartInstallationInspectionCommand());

        Bus::assertDispatched(InspectInstallationStorage::class);
    }
}
