<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Attributes\DataResolver;
use Closure;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Tests\Fixtures\PageFamilies\TypeOrderPage;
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
}
