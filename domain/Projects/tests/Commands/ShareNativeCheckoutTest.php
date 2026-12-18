<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ShareNativeCheckout\ShareNativeCheckoutCommand;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Tests\Support\SeedsNativeHosts;

#[CommandTest(ShareNativeCheckoutCommand::class)]
final class ShareNativeCheckoutTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_native_child_shares_the_checkout_its_host_s_run_mounted(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'codex');

        $this->play($runId, 'codex', 'subagent start');
        $this->play($runId, 'codex', 'subagent start');

        $this->assertDatabaseHas('project_checkouts', [
            'role' => CheckoutRole::Native->value,
            'shared_from_id' => $checkout->id,
            'storage_id' => $checkout->storage_id,
            'operation_id' => $checkout->operation_id,
            'status' => ProjectCheckoutStatus::Ready->value,
        ]);

        $this->assertDatabaseCount('project_checkouts', 2);
    }

    public function test_a_child_of_a_run_in_the_scratch_folder_gets_no_checkout(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->runOf($host->actorId, 'claude', None::create());

        $this->play($runId, 'claude', 'subagent start');

        $this->assertDatabaseCount('project_checkouts', 1);
    }
}
