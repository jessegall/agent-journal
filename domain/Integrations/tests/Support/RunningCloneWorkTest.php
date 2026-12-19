<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Exceptions\DomainSwitchRefused;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\StartRepositoryReimport\StartRepositoryReimportCommand;
use Domain\Integrations\Support\RunningCloneWork;

#[Tests(RunningCloneWork::class)]
final class RunningCloneWorkTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_clone_in_progress_is_running_work_that_keeps_the_domain_on(): void
    {
        $failed = $this->failedImport();
        $source = $this->app->make(RunningCloneWork::class);

        $this->assertSame([], $source->runningWork());

        $this->dispatch(new StartRepositoryReimportCommand($failed->id));

        $this->assertCount(1, $source->runningWork());

        $data = UpdateDomainSwitchData::new(false);

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateDomainSwitchCommand('integrations', $data)),
            DomainSwitchRefused::class,
        );
    }
}
