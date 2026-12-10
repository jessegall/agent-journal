<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Reflection;

use App\Support\Reflection\CatalogueReflectorFactory;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\Exceptions\QuestionNotNegatable;
use App\Support\Reflection\Reflector;
use Tests\Fixtures\Reflection\Labelled;
use Tests\Fixtures\Reflection\MarkedPackage;
use Tests\Fixtures\Reflection\Package;
use Tests\Fixtures\Reflection\PackageSize;
use Tests\Fixtures\Reflection\Stamped;
use Tests\Deprecated\Support\ReflectionTestCase;

/**
 * A Reflector answers every question about a type that callers used PHP's type functions for, its not() view answers
 * each the other way, and the factory hands out the same Reflectors as Reflector::of.
 */
final class ReflectorTypeQuestionsTest extends ReflectionTestCase
{
    public function test_a_name_that_loads_nothing_replies_no_and_keeps_nothing(): void
    {
        $this->assertFalse(Reflector::exists('Tests\Fixtures\Reflection\NoSuchPackage'));
        $this->assertTrue(Reflector::find('Tests\Fixtures\Reflection\NoSuchPackage')->isEmpty());
        $this->assertFalse(Reflector::factory()->isSubclassOf('Tests\Fixtures\Reflection\NoSuchPackage', Package::class));
        $this->assertTrue(Reflector::factory()->isSubclassOf(MarkedPackage::class, Package::class));
        $this->assertSame(Reflector::of(Package::class), Reflector::find(Package::class)->get());
    }

    public function test_the_type_questions_reply_as_php_does(): void
    {
        $package = Reflector::of(Package::class);
        $marked = Reflector::of(MarkedPackage::class);

        $this->assertTrue($package->isClass());
        $this->assertFalse(Reflector::of(Labelled::class)->isClass());
        $this->assertTrue($package->is(Package::class));
        $this->assertFalse($package->isSubclassOf(Package::class));
        $this->assertTrue($marked->isSubclassOf(Package::class));
        $this->assertTrue($marked->implements(Labelled::class));
        $this->assertFalse($marked->implements(Package::class));
        $this->assertTrue($marked->uses(Stamped::class));
        $this->assertTrue($package->isInstance(new MarkedPackage()));
        $this->assertFalse($marked->isInstance(new Package()));
        $this->assertFalse($package->isInstance('Tests\Fixtures\Reflection\Package'));
        $this->assertSame([Labelled::class], array_map(fn (Reflector $type) => $type->name(), $package->interfaces()));
        $this->assertTrue(Reflector::of(PackageSize::class)->isEnum());
    }

    public function test_not_replies_each_question_the_other_way(): void
    {
        $marked = Reflector::of(MarkedPackage::class);

        $this->assertFalse($marked->not()->isSubclassOf(Package::class));
        $this->assertTrue($marked->not()->isAbstract());
        $this->assertTrue($marked->not()->is(PackageSize::class));
        $this->assertTrue($marked->not()->hasMethod('absent'));
        $this->assertFalse($marked->not()->uses(Stamped::class));
    }

    public function test_not_refuses_a_method_that_replies_no_yes_or_no(): void
    {
        $this->expectException(QuestionNotNegatable::class);

        Reflector::of(MarkedPackage::class)->not()->name();
    }

    public function test_the_factory_hands_out_the_catalogue_reflectors_for_a_name_or_an_object(): void
    {
        $factory = new CatalogueReflectorFactory();

        $this->assertInstanceOf(ReflectorFactory::class, $factory);
        $this->assertSame(Reflector::of(Package::class), $factory->make(Package::class));
        $this->assertSame(Reflector::of(Package::class), $factory->make(new Package()));
    }
}
