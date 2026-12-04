<?php

declare(strict_types=1);

namespace Tests\Unit\Reflection;

use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Tests\Fixtures\Reflection\Attributes\MemberMarker;
use Tests\Fixtures\Reflection\DefaultsParcel;
use Tests\Fixtures\Reflection\Labelled;
use Tests\Fixtures\Reflection\MemberParcel;
use Tests\Fixtures\Reflection\MemberParcelChild;
use Tests\Fixtures\Reflection\Parcel;
use Tests\Fixtures\Reflection\ParcelSize;
use Tests\Fixtures\Reflection\Stamped;
use Tests\Support\ReflectionTestCase;

/**
 * A Reflector walks its parents only when asked, names its traits, and answers the class, method and parameter
 * questions the declaration readers ask, each kept once read.
 */
final class ReflectorLineageTest extends ReflectionTestCase
{
    public function test_the_parent_walk_gives_the_class_and_then_each_parent_nearest_first(): void
    {
        $child = Reflector::of(MemberParcelChild::class);

        $this->assertSame(
            [MemberParcelChild::class, MemberParcel::class],
            array_map(fn (Reflector $class) => $class->name(), $child->lineage()),
        );
        $this->assertSame(Reflector::of(MemberParcel::class), $child->parent()->get());
        $this->assertTrue(Reflector::of(MemberParcel::class)->parent()->isEmpty());
        $this->assertSame($child->parent(), $child->parent());
    }

    public function test_the_closest_declaration_is_picked_by_walking_the_lineage(): void
    {
        $closest = array_values(array_filter(
            Reflector::of(MemberParcelChild::class)->lineage(),
            fn (Reflector $class) => $class->method('overridden')->declaringClass() === $class,
        ))[0];

        $this->assertSame(MemberParcelChild::class, $closest->name());
        $this->assertSame('child', $closest->method('overridden')->attribute(MemberMarker::class)->label);
    }

    public function test_methods_list_inherited_members_with_their_declaring_class(): void
    {
        $child = Reflector::of(MemberParcelChild::class);
        $inherited = array_values(array_filter(
            $child->methods(),
            fn (ReflectedMethod $method) => $method->name() === 'inherited',
        ))[0];

        $this->assertSame(MemberParcel::class, $inherited->declaringClass()->name());
        $this->assertSame($child->method('inherited'), $inherited);
        $this->assertSame($child->methods(), $child->methods());
    }

    public function test_the_public_instance_walk_visits_only_own_methods_without_using_the_cache(): void
    {
        $child = Reflector::of(MemberParcelChild::class);
        $methods = iterator_to_array($child->ownPublicInstanceMethods(), false);

        $this->assertSame(['overridden'], array_map(fn (ReflectedMethod $method) => $method->name(), $methods));
        $this->assertNotSame($child->method('overridden'), $methods[0]);
        $this->assertSame('child', $methods[0]->attribute(MemberMarker::class)->label);
    }

    public function test_class_questions_reply_as_php_declares_them(): void
    {
        $this->assertSame('MemberParcelChild', Reflector::of(MemberParcelChild::class)->shortName());
        $this->assertSame(
            [Stamped::class],
            array_map(fn (Reflector $trait) => $trait->name(), Reflector::of(Parcel::class)->traits()),
        );
        $this->assertSame([], Reflector::of(MemberParcel::class)->traits());
        $this->assertTrue(Reflector::of(Labelled::class)->isInterface());
        $this->assertTrue(Reflector::of(ParcelSize::class)->isEnum());
        $this->assertFalse(Reflector::of(Parcel::class)->isAbstract());
        $this->assertNotSame(
            Reflector::of(DefaultsParcel::class)->newInstanceWithoutConstructor(),
            Reflector::of(DefaultsParcel::class)->newInstanceWithoutConstructor(),
        );
    }

    public function test_parameter_questions_reply_defaults_and_modifiers(): void
    {
        $parameters = Reflector::of(DefaultsParcel::class)->constructor()->get()->parameters();
        $stamp = Reflector::of(DefaultsParcel::class)->method('stamp')->parameters();

        $this->assertSame(DefaultsParcel::class.'::LIMIT', $parameters[0]->defaultConstantName()->get());
        $this->assertSame(3, $parameters[0]->defaultValue());
        $this->assertTrue($parameters[1]->defaultConstantName()->isEmpty());
        $this->assertSame('parcel', $parameters[1]->defaultValue());
        $this->assertSame(ParcelSize::Small, $parameters[2]->defaultValue());
        $this->assertTrue($parameters[3]->allowsNull());
        $this->assertFalse($parameters[0]->allowsNull());
        $this->assertTrue($stamp[0]->isPassedByReference());
        $this->assertFalse($stamp[0]->hasDefaultValue());
        $this->assertTrue($stamp[1]->isVariadic());
        $this->assertTrue(Reflector::of(DefaultsParcel::class)->hasProperty('count'));
    }
}
