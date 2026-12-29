<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Attributes\DataResolver;
use Closure;
use Domain\Core\Inboxes\Events\InboxEvent;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Tests\Fixtures\PageFamilies\TypeOrderPage;
use Tests\Fixtures\PageFamilies\WordReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A value is read when it is sent, whichever place its lazy type has among the types of the property.
 */
#[TestSubject(DataResolver::class)]
final class DataResolverTest extends EngineTestCase
{
    public function test_the_place_of_the_lazy_type_makes_no_difference(): void
    {
        $this->actor();

        $values = TypeOrderPage::from()->toArray();

        foreach (['lazyFirst', 'lazyLast', 'lazyBetween'] as $name) {
            $this->assertInstanceOf(Closure::class, $values[$name], $name);
            $this->assertSame('word', $values[$name]());
        }

        $this->assertInstanceOf(LiveProp::class, $values['liveFirst']);
        $this->assertInstanceOf(LiveProp::class, $values['liveLast']);
        $this->assertInstanceOf(OptionalProp::class, $values['optionalLast']);
    }

    public function test_a_value_that_may_be_lazy_or_live_is_live(): void
    {
        $this->actor();

        $this->assertInstanceOf(LiveProp::class, TypeOrderPage::from()->toArray()['lazyBeforeLive']);
    }

    public function test_a_page_reader_gives_a_lazy_value(): void
    {
        $this->actor();

        $value = TypeOrderPage::from()->toArray()['readerWord'];

        $this->assertInstanceOf(Closure::class, $value);
        $this->assertSame('reader word', $value());
    }

    public function test_a_page_reader_supplies_live_signals(): void
    {
        $this->actor();

        $value = TypeOrderPage::from()->toArray()['liveReaderWord'];

        $this->assertInstanceOf(LiveProp::class, $value);
        $this->assertTrue($value->isLive());
        $listeners = $value->liveListeners();
        $events = $listeners[0]['events'];

        $this->assertSame([DataResolver::broadcastNameOf(InboxEvent::class), '.custom.event'], $events);
    }

    public function test_a_reader_instance_supplies_live_signals(): void
    {
        $this->actor();

        $value = DataResolver::liveReadOfReader(new WordReader());
        $listeners = $value->liveListeners();

        $this->assertSame([DataResolver::broadcastNameOf(InboxEvent::class), '.custom.event'], $listeners[0]['events']);
    }

    public function test_a_reader_is_made_for_each_actor(): void
    {
        $first = $this->actor();
        $firstValue = TypeOrderPage::from()->toArray()['readerActor'];
        $this->assertSame($first->actorId(), $firstValue());

        $second = $this->actor();
        $secondValue = TypeOrderPage::from()->toArray()['readerActor'];
        $this->assertSame($second->actorId(), $secondValue());
    }
}
