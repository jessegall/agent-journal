<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Listeners\ShareNativeCheckout;
use Domain\Projects\Tests\Support\SeedsNativeHosts;

#[ListenerTest(ShareNativeCheckout::class)]
final class ShareNativeCheckoutTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_recorded_start_shares_the_host_s_checkout(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $this->play($runId, 'claude', 'subagent start');

        $this->assertDatabaseHas('project_checkouts', [
            'role' => CheckoutRole::Native->value,
            'shared_from_id' => $checkout->id,
        ]);
    }
}
