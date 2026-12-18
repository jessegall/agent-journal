<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RecordRunCheckout\RecordRunCheckoutCommand;
use Domain\Projects\Tests\Support\SeedsNativeHosts;

#[CommandTest(RecordRunCheckoutCommand::class)]
final class RecordRunCheckoutTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_run_in_the_project_folder_records_the_exact_checkout_it_mounted(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $this->assertDatabaseHas('project_run_checkouts', [
            'driver_run_id' => $runId,
            'checkout_id' => $checkout->id,
            'storage_id' => $checkout->storage_id,
            'storage_generation' => $checkout->generation,
            'mount_digest' => $checkout->mountDigest(),
        ]);
    }

    public function test_an_actor_without_a_ready_checkout_records_nothing(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'claude', None::create());

        $this->dispatch(new RecordRunCheckoutCommand($runId));

        $this->assertDatabaseCount('project_run_checkouts', 0);
    }
}
