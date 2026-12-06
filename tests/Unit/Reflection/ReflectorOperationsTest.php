<?php

declare(strict_types=1);

namespace Tests\Unit\Reflection;

use App\Support\Reflection\ReflectedEnumCase;
use App\Support\Reflection\Reflector;
use ArrayObject;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Reflection\Attributes\CaseMarker;
use Tests\Fixtures\Reflection\GhostPackage;
use Tests\Fixtures\Reflection\MarkedSize;
use Tests\Fixtures\Reflection\Package;
use Tests\Fixtures\Reflection\PackageSize;
use WeakReference;

/**
 * A Reflector keeps its structural answers, an absent file and enum cases included, while the operations that build
 * objects run on every call and keep neither the object nor the initializer.
 */
final class ReflectorOperationsTest extends TestCase
{
    public function test_two_lazy_ghosts_are_independent_and_neither_is_kept(): void
    {
        $reflector = Reflector::of(GhostPackage::class);
        $first = $reflector->newLazyGhost(fn (GhostPackage $ghost) => $ghost->__construct('first'));
        $second = $reflector->newLazyGhost(fn (GhostPackage $ghost) => $ghost->__construct('second'));
        $reference = WeakReference::create($first);

        $this->assertNotSame($first, $second);
        $this->assertSame('first', $first->label);
        $this->assertSame('second', $second->label);

        unset($first);

        $this->assertNull($reference->get());
    }

    public function test_building_through_the_constructor_runs_on_every_call(): void
    {
        $reflector = Reflector::of(GhostPackage::class);

        $this->assertNotSame($reflector->newInstance('one'), $reflector->newInstance('one'));
        $this->assertSame('two', $reflector->newInstance('two')->label);
    }

    public function test_an_internal_class_has_no_file_and_the_absence_is_kept(): void
    {
        $reflector = Reflector::of(ArrayObject::class);

        $this->assertTrue($reflector->fileName()->isEmpty());
        $this->assertSame($reflector->fileName(), $reflector->fileName());
        $this->assertStringEndsWith('Package.php', Reflector::of(Package::class)->fileName()->get());
    }

    public function test_a_first_class_callable_is_named_for_the_method_it_stands_for(): void
    {
        $this->assertSame('reflectionCount', Reflector::functionNameOf(self::reflectionCount(...)));
    }

    public function test_enum_cases_and_their_attributes_are_read_once(): void
    {
        $reflector = Reflector::of(MarkedSize::class);
        $cases = $reflector->cases();

        $this->assertSame($cases, $reflector->cases());
        $this->assertSame(['Small', 'Large'], array_map(fn (ReflectedEnumCase $case) => $case->name(), $cases));
        $this->assertSame(MarkedSize::Small, $cases[0]->value());
        $this->assertSame('small', $cases[0]->attribute(CaseMarker::class)->label);
        $this->assertSame($cases[0]->attribute(CaseMarker::class), $cases[0]->attribute(CaseMarker::class));
        $this->assertFalse($cases[1]->hasAttribute(CaseMarker::class));
        $this->assertSame('string', $reflector->backingType()->get());
        $this->assertTrue(Reflector::of(PackageSize::class)->backingType()->isEmpty());
        $this->assertSame([], Reflector::of(Package::class)->cases());
    }

    private static function reflectionCount(): int
    {
        return 1;
    }
}
