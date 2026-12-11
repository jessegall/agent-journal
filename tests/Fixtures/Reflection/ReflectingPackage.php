<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reflection;

use App\Deprecated\Bus\Concerns\Reflects;
use App\Engine\Reflection\Reflector;

/**
 * A class that reflects itself, or a target it is given, through the Reflects trait.
 */
class ReflectingPackage
{
    use Reflects;

    /**
     * @return Reflector<static>
     */
    public function reflectorOfItself(): Reflector
    {
        return $this->reflect();
    }

    /**
     * @return Reflector<Package>
     */
    public function reflectorOf(Package $package): Reflector
    {
        return static::reflect($package);
    }
}
