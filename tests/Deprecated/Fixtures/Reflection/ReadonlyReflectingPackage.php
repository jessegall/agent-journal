<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reflection;

use App\Deprecated\Bus\Concerns\Reflects;
use App\Engine\Reflection\Reflector;

/**
 * A final readonly class that reflects itself.
 */
final readonly class ReadonlyReflectingPackage
{
    use Reflects;

    public function __construct(public string $label) {}

    /**
     * @return Reflector<self>
     */
    public static function reflector(): Reflector
    {
        return self::reflect();
    }
}
