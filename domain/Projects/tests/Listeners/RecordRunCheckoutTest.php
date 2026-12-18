<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Listeners\RecordRunCheckout;
use Domain\Projects\Tests\Support\SeedsNativeHosts;

#[ListenerTest(RecordRunCheckout::class)]
final class RecordRunCheckoutTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_only_a_run_in_the_project_folder_gets_a_checkout(): void
    {
        [$host] = $this->hostWithCheckout();

        $mounted = $this->mountedRunOf($host, 'claude');
        $scratch = $this->runOf($host->actorId, 'codex', new Some(WorkingFolderReader::SCRATCH_FOLDER));

        $this->assertDatabaseHas('project_run_checkouts', ['driver_run_id' => $mounted]);
        $this->assertDatabaseMissing('project_run_checkouts', ['driver_run_id' => $scratch]);
    }

    public function test_a_terminal_run_on_a_user_s_machine_gets_none(): void
    {
        [$host] = $this->hostWithCheckout();

        $this->runOf($host->actorId, 'claude', None::create());

        $this->assertDatabaseCount('project_run_checkouts', 0);
    }
}
