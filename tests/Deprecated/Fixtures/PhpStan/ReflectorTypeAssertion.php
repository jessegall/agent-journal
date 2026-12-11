<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan;

use App\Engine\Reflection\Reflector;
use Tests\Fixtures\Reflection\Attributes\Marker;
use Tests\Fixtures\Reflection\Package;

use function PHPStan\Testing\assertType;

/**
 * The types PHPStan infers for the reflection wrapper's reads; ReflectorTypesTest checks each assertType.
 */
class ReflectorTypeAssertion
{
    public function reflectorTypes(Package $package): void
    {
        assertType('App\Engine\Reflection\Reflector<Tests\Fixtures\Reflection\Package>', Reflector::of(Package::class));
        assertType('App\Engine\Reflection\Reflector<Tests\Fixtures\Reflection\Package>', Reflector::of($package));
    }

    public function attributeTypes(): void
    {
        foreach (Reflector::of(Package::class)->attributes(Marker::class) as $marker) {
            assertType('Tests\Fixtures\Reflection\Attributes\Marker', $marker);
        }
    }
}
