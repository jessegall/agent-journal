<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Reflection;

use App\Support\Reflection\Exceptions\ClassMissing;
use App\Support\Reflection\ReflectionCatalogue;
use App\Support\Reflection\Reflector;
use ArrayObject;
use Illuminate\Container\Container;
use Symfony\Component\Process\Process;
use Tests\Fixtures\Reflection\Labelled;
use Tests\Fixtures\Reflection\Package;
use Tests\Fixtures\Reflection\PackageSize;
use Tests\Fixtures\Reflection\Stamped;
use Tests\Deprecated\Support\ReflectionTestCase;
use WeakReference;

/**
 * One Reflector per loaded type in a catalogue, whatever spelling or object names the type, with no object kept and
 * no missing name remembered.
 */
final class ReflectorCatalogueTest extends ReflectionTestCase
{
    public function test_a_class_name_and_an_object_of_it_share_one_reflector(): void
    {
        $reflector = Reflector::of(Package::class);

        $this->assertSame($reflector, Reflector::of(new Package()));
        $this->assertSame($reflector, Reflector::of(new Package()));
        $this->assertSame(Package::class, $reflector->name());
    }

    public function test_an_alias_a_leading_backslash_and_another_letter_case_reach_the_canonical_reflector(): void
    {
        if (! Reflector::exists('Tests\Fixtures\Reflection\PackageAlias')) {
            class_alias(Package::class, 'Tests\Fixtures\Reflection\PackageAlias');
        }

        $reflector = Reflector::of(Package::class);

        $this->assertSame($reflector, Reflector::of('Tests\Fixtures\Reflection\PackageAlias'));
        $this->assertSame($reflector, Reflector::of('\\'.Package::class));
        $this->assertSame($reflector, Reflector::of('tests\fixtures\reflection\PACKAGE'));
        $this->assertSame(Package::class, Reflector::of('TESTS\FIXTURES\REFLECTION\package')->name());
    }

    public function test_an_unknown_name_fails_every_time_it_is_requested(): void
    {
        foreach ([1, 2] as $attempt) {
            try {
                Reflector::of('Tests\Fixtures\Reflection\NoSuchPackage');
                $this->fail("Attempt {$attempt} found a class that does not exist.");
            } catch (ClassMissing $missing) {
                $this->assertStringContainsString('Tests\Fixtures\Reflection\NoSuchPackage', $missing->getMessage());
            }
        }
    }

    public function test_the_reflected_object_is_not_kept_alive(): void
    {
        $package = new Package();
        $reference = WeakReference::create($package);

        Reflector::of($package);
        unset($package);

        $this->assertNull($reference->get());
    }

    public function test_interfaces_traits_enums_anonymous_and_internal_classes_are_reflected(): void
    {
        $anonymous = new class {};

        $this->assertSame(Labelled::class, Reflector::of(Labelled::class)->name());
        $this->assertSame(Stamped::class, Reflector::of(Stamped::class)->name());
        $this->assertSame(PackageSize::class, Reflector::of(PackageSize::Small)->name());
        $this->assertSame($anonymous::class, Reflector::of($anonymous)->name());
        $this->assertSame(Reflector::of($anonymous), Reflector::of($anonymous::class));
        $this->assertSame(ArrayObject::class, Reflector::of('arrayobject')->name());
    }

    public function test_reflectors_are_shared_only_within_their_application_catalogue(): void
    {
        $first = Reflector::of(Package::class);
        $container = new Container();
        $container->singleton(ReflectionCatalogue::class);
        Container::setInstance($container);

        $second = Reflector::of(Package::class);

        $this->assertNotSame($first, $second);
        $this->assertSame($second, Reflector::of(Package::class));
    }

    public function test_reflection_works_before_any_application_exists(): void
    {
        $script = 'require "vendor/autoload.php"; echo App\Support\Reflection\Reflector::of("arrayobject")->name();';
        $process = new Process([PHP_BINARY, '-r', $script], dirname(__DIR__, 3));

        $process->mustRun();

        $this->assertSame(ArrayObject::class, $process->getOutput());
    }
}
