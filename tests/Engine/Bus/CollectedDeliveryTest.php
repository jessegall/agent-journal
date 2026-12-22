<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\CommandBus;
use Illuminate\Support\Facades\Event;
use LogicException;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\StockTwoBoxesCommand;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\EngineTest;

#[EngineTest(CommandBus::class)]
final class CollectedDeliveryTest extends TestDomainTestCase
{
    public function test_a_listener_that_fails_keeps_none_of_the_other_collected_messages_from_being_sent(): void
    {
        $this->actor();

        Event::listen(BoxStocked::class, static function (BoxStocked $event): void {
            if ($event->label === 'First') {
                throw new LogicException('The first listener fails.');
            }
        });

        $this->assertThrows(fn () => $this->dispatch(new StockTwoBoxesCommand()), LogicException::class);

        $this->assertSame(['First', 'Second'], Box::query()->orderBy('label')->pluck('label')->all());
    }
}
