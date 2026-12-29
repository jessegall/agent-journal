<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Dto;

use Domain\Terminals\Dto\WaiterAbilities;
use Domain\Terminals\Enums\WaiterHeader;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WaiterAbilities::class)]
final class WaiterAbilitiesTest extends EngineTestCase
{
    #[TestWith([['Journal-Takes-Wake' => 'yes'], true, false])]
    #[TestWith([['Journal-Takes-Wake' => 'no'], false, true])]
    #[TestWith([[], false, false])]
    public function test_a_waiter_has_room_for_a_line_is_full_or_asks_elsewhere(
        array $headers,
        bool $hasRoom,
        bool $isFull,
    ): void {
        $waiter = $this->waiterWith($headers);

        $this->assertSame($hasRoom, $waiter->hasRoomForLine());
        $this->assertSame($isFull, $waiter->isFull());
    }

    #[TestWith([[], true, false, true])]
    #[TestWith([[], false, true, false])]
    #[TestWith([['Journal-Takes-Wake' => 'yes'], true, true, false])]
    #[TestWith([['Journal-Work-Signal' => 'yes', 'Journal-Takes-Wake' => 'yes'], true, false, false])]
    #[TestWith([['Journal-Work-Signal' => 'yes', 'Journal-Takes-Wake' => 'yes'], false, true, true])]
    #[TestWith([['Journal-Work-Signal' => 'yes', 'Journal-Takes-Wake' => 'no'], true, false, false])]
    #[TestWith([['Journal-Work-Signal' => 'yes', 'Journal-Takes-Wake' => 'no'], false, true, true])]
    #[TestWith([['Journal-Work-Signal' => 'yes', 'Journal-Takes-Wake' => 'yes'], false, false, false])]
    public function test_it_asks_again_soon_only_when_nothing_else_wakes_it(
        array $headers,
        bool $isWorking,
        bool $isWaitedFor,
        bool $isSoon,
    ): void {
        $this->assertSame($isSoon, $this->waiterWith($headers)->asksAgainSoon($isWorking, $isWaitedFor));
    }

    public function test_an_older_bundle_can_do_nothing_of_it(): void
    {
        $older = $this->waiterWith([]);

        $this->assertFalse($older->usesSignal);
        $this->assertFalse($older->takesInterrupts);
        $this->assertFalse($older->typesSettings);

        $newer = $this->waiterWith([
            WaiterHeader::WorkSignal->value => 'yes',
            WaiterHeader::TakesInterrupts->value => 'yes',
            WaiterHeader::TakesSettings->value => 'yes',
        ]);

        $this->assertTrue($newer->usesSignal);
        $this->assertTrue($newer->takesInterrupts);
        $this->assertTrue($newer->typesSettings);
    }

    /**
     * What a waiter that sends the headers can do.
     *
     * @param  array<string, string>  $headers
     * @return WaiterAbilities
     */
    private function waiterWith(array $headers): WaiterAbilities
    {
        $request = new Request();

        $request->headers->add($headers);

        return WaiterAbilities::in($request);
    }
}
