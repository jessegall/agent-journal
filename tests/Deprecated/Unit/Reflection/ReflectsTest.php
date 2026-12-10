<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Reflection;

use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use Tests\Fixtures\Reflection\Package;
use Tests\Fixtures\Reflection\ReadonlyReflectingPackage;
use Tests\Fixtures\Reflection\ReflectingPackage;
use Tests\Fixtures\Reflection\ReflectingPackageChild;
use Tests\Fixtures\Reflection\ReflectingSize;
use Tests\Deprecated\Support\ReflectionTestCase;

/**
 * The Reflects trait reflects the class that calls it, a subclass as itself, or the target it is given, and adds no
 * state to the class that uses it.
 */
final class ReflectsTest extends ReflectionTestCase
{
    public function test_a_class_reflects_itself_and_a_subclass_reflects_the_subclass(): void
    {
        $this->assertSame(Reflector::of(ReflectingPackage::class), new ReflectingPackage()->reflectorOfItself());
        $this->assertSame(Reflector::of(ReflectingPackageChild::class), new ReflectingPackageChild()->reflectorOfItself());
    }

    public function test_a_given_target_is_reflected_instead_of_the_caller(): void
    {
        $this->assertSame(Reflector::of(Package::class), new ReflectingPackage()->reflectorOf(new Package()));
    }

    public function test_a_final_readonly_class_and_an_enum_use_the_trait_without_a_property_alone(): void
    {
        $this->assertSame(ReadonlyReflectingPackage::class, ReadonlyReflectingPackage::reflector()->name());
        $this->assertSame(ReflectingSize::class, ReflectingSize::Large->reflector()->name());
        $actual = array_map(
            fn (ReflectedProperty $property) => $property->name(),
            ReadonlyReflectingPackage::reflector()->properties(),
        );
        $this->assertSame(['label'], $actual);
    }
}
