<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Dto\TransferSlot;
use Domain\Integrations\Support\TransferSlotKeeper;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TransferSlotKeeper::class)]
final class TransferSlotKeeperTest extends EngineTestCase
{
    public function test_an_agent_has_four_slots_and_another_agent_has_its_own(): void
    {
        $this->assertCount(4, $this->slotsOf('one', 5));
        $this->assertCount(1, $this->slotsOf('two', 1));
    }

    public function test_all_agents_together_leave_half_of_the_requests_of_the_journal_free(): void
    {
        foreach (['one', 'two', 'three', 'four'] as $agent) {
            $this->assertCount(4, $this->slotsOf($agent, 4));
        }

        $this->assertCount(0, $this->slotsOf('five', 1));
    }

    public function test_a_slot_is_given_back_when_everything_was_sent_and_when_the_transfer_breaks_off(): void
    {
        [$slot] = $this->slotsOf('one', 4);

        $response = $slot->during(static fn (): Response => new StreamedResponse(static function (): void {
            throw new RuntimeException('The server broke it off.');
        }));

        $this->assertCount(0, $this->slotsOf('one', 1));

        try {
            $response->sendContent();
        } catch (RuntimeException) {
        }

        $slots = $this->slotsOf('one', 1);

        $this->assertCount(1, $slots);

        $slots[0]->during(static fn (): Response => new Response());

        $this->assertCount(1, $this->slotsOf('one', 1));
    }

    public function test_the_slot_of_a_transfer_nobody_keeps_is_free_after_a_while_and_one_that_goes_on_stays(): void
    {
        [$kept] = $this->slotsOf('one', 4);

        $this->travel(TransferSlot::SECONDS - 10)->seconds();

        $kept->keep();

        $this->travel(20)->seconds();

        $this->assertCount(3, $this->slotsOf('one', 4));
    }

    /**
     * The slots the agent gets when it takes the number of them.
     *
     * @return list<TransferSlot>
     */
    private function slotsOf(string $agentId, int $count): array
    {
        $keeper = $this->app->make(TransferSlotKeeper::class);
        $slots = [];

        for ($number = 1; $number <= $count; $number++) {
            array_push($slots, ...$keeper->slotFor($agentId));
        }

        return $slots;
    }
}
