<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\TransferSlot;
use Domain\Integrations\Support\TransferSlotKeeper;
use Illuminate\Support\Facades\Bus;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TransferSlotKeeper::class)]
final class TransferSlotKeeperTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_an_agent_has_twelve_slots_and_another_agent_has_its_own(): void
    {
        $this->assertCount(12, $this->slotsOf('one', 13));
        $this->assertCount(1, $this->slotsOf('two', 1));
    }

    public function test_a_main_agent_and_its_childs_share_their_slots(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $this->actor();

        [$main, $child] = $this->assignedFamily();

        $this->assertCount(5, $this->slotsOf($child->actorId, 5));
        $this->assertCount(7, $this->slotsOf($main->actorId, 8));
        $this->assertCount(0, $this->slotsOf($child->actorId, 1));
    }

    public function test_all_agents_together_leave_half_of_the_requests_of_the_journal_free(): void
    {
        $this->assertCount(12, $this->slotsOf('one', 12));
        $this->assertCount(4, $this->slotsOf('two', 5));
        $this->assertCount(0, $this->slotsOf('three', 1));
    }

    public function test_the_journal_itself_reads_also_when_every_slot_is_taken(): void
    {
        $this->slotsOf('one', 12);
        $this->slotsOf('two', 4);

        $keeper = $this->app->make(TransferSlotKeeper::class);

        $this->assertTrue($keeper->slotFor(new ContainerCaller('one', isJournal: true))->isDefined());
    }

    public function test_a_slot_is_given_back_when_everything_was_sent_and_when_the_transfer_breaks_off(): void
    {
        [$slot] = $this->slotsOf('one', 12);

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

    public function test_a_transfer_that_reads_nothing_keeps_its_slot_until_the_front_door_ends_it(): void
    {
        $this->slotsOf('one', 12);

        $this->travel(30)->minutes();

        $this->assertCount(0, $this->slotsOf('one', 1));

        $this->travel(TransferSlot::SECONDS)->seconds();

        $this->assertCount(1, $this->slotsOf('one', 1));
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
            array_push($slots, ...$keeper->slotFor(new ContainerCaller($agentId)));
        }

        return $slots;
    }
}
