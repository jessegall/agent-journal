<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Records;

use App\Deprecated\Records\Commands\DeliverDueFacts\DeliverDueFactsCommand;
use App\Deprecated\Records\Enums\FactDeliveryStatus;
use App\Deprecated\Records\Models\PendingFactDelivery;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A pass hands over the deliveries that are due, at most its limit, oldest first; a delivery for a listener no domain
 * declares is cancelled, and one not due yet is left waiting.
 */
#[TestsCommand(DeliverDueFactsCommand::class)]
final class DeliverDueFactsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_pass_hands_over_the_oldest_due_deliveries_up_to_its_limit(): void
    {
        $oldest = PendingFactDelivery::create('tests.gone-listener', 'tests.fact', 1, 'occurrence-1', []);
        $this->travel(1)->seconds();
        $newer = PendingFactDelivery::create('tests.gone-listener', 'tests.fact', 1, 'occurrence-2', []);
        $this->travel(1)->seconds();

        $this->journal->asSystem(new DeliverDueFactsCommand(1));

        $this->assertSame(FactDeliveryStatus::Cancelled, $oldest->refresh()->status);
        $this->assertSame(FactDeliveryStatus::Pending, $newer->refresh()->status);
    }

    public function test_a_delivery_held_by_a_claim_waits_until_the_claim_runs_out(): void
    {
        $delivery = PendingFactDelivery::create('tests.gone-listener', 'tests.fact', 1, 'occurrence-1', []);
        $delivery->claim();

        $this->journal->asSystem(new DeliverDueFactsCommand());

        $this->assertSame(FactDeliveryStatus::Claimed, $delivery->refresh()->status);

        $this->travel(PendingFactDelivery::CLAIM_SECONDS + 1)->seconds();
        $this->journal->asSystem(new DeliverDueFactsCommand());

        $this->assertSame(FactDeliveryStatus::Cancelled, $delivery->refresh()->status);
    }
}
