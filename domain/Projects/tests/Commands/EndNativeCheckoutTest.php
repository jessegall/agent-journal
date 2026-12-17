<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\EndNativeCheckout\EndNativeCheckoutCommand;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Tests\Support\SeedsNativeHosts;

#[CommandTest(EndNativeCheckoutCommand::class)]
final class EndNativeCheckoutTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_finished_child_s_share_ends_and_the_host_keeps_its_checkout(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'codex');

        $this->play($runId, 'codex', 'subagent start');
        $this->play($runId, 'codex', 'subagent stop');

        $this->assertDatabaseHas('project_checkouts', [
            'role' => CheckoutRole::Native->value,
            'status' => ProjectCheckoutStatus::Ended->value,
        ]);

        $this->assertDatabaseHas('project_checkouts', [
            'id' => $checkout->id,
            'status' => ProjectCheckoutStatus::Ready->value,
        ]);
    }
}
