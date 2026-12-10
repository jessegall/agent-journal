<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Bus\Concerns\Reflects;
use App\Engine\Reflection\Reflector;
use Tests\Fixtures\Reflection\Attributes\Marker;
use Tests\Fixtures\Reflection\Package;

use function PHPStan\Testing\assertType;

/**
 * The types PHPStan infers for the reflection wrapper's reads; ReflectorTypesTest checks each assertType.
 */
class ReflectorTypeAssertion
{
    use Reflects;

    public function reflectorTypes(Package $package): void
    {
        assertType('App\Support\Reflection\Reflector<static(Tests\Fixtures\PhpStan\ReflectorTypeAssertion)>', $this->reflect());
        assertType('App\Support\Reflection\Reflector<Tests\Fixtures\Reflection\Package>', static::reflect(Package::class));
        assertType('App\Support\Reflection\Reflector<Tests\Fixtures\Reflection\Package>', static::reflect($package));
        assertType('App\Support\Reflection\Reflector<Tests\Fixtures\Reflection\Package>', Reflector::of(Package::class));
        assertType('App\Support\Reflection\Reflector<Tests\Fixtures\Reflection\Package>', Reflector::of($package));
    }

    public function attributeTypes(): void
    {
        assertType('App\Bus\Attributes\RetainedActorRequestKey', $this->reflect()->attribute(RetainedActorRequestKey::class));
        assertType(
            'PhpOption\Option<App\Bus\Attributes\RetainedActorRequestKey>',
            $this->reflect()->attributes(RetainedActorRequestKey::class)->first(),
        );
        assertType('App\Bus\Attributes\RetainedActorRequestKey', $this->reflect()->attributes(RetainedActorRequestKey::class)->first()->get());

        foreach (static::reflect(Package::class)->attributes(Marker::class) as $marker) {
            assertType('Tests\Fixtures\Reflection\Attributes\Marker', $marker);
        }
    }
}
