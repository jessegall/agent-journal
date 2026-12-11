<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reflection;

use App\Deprecated\Bus\Concerns\Reflects;
use App\Engine\Reflection\Reflector;

/**
 * An enum that reflects itself.
 */
enum ReflectingSize
{
    use Reflects;

    case Large;

    /**
     * @return Reflector<self>
     */
    public function reflector(): Reflector
    {
        return self::reflect();
    }
}
