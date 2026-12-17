<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Listeners\EndNativeCheckout;
use Domain\Projects\Tests\Support\SeedsNativeHosts;

#[ListenerTest(EndNativeCheckout::class)]
final class EndNativeCheckoutTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_an_interrupted_child_s_share_ends(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $this->play($runId, 'claude', 'subagent start');

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertDatabaseHas('project_checkouts', [
            'role' => CheckoutRole::Native->value,
            'status' => ProjectCheckoutStatus::Ended->value,
        ]);
    }
}
