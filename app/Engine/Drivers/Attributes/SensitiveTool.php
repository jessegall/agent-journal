<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Attributes;

use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * A tool whose arguments, summary and refusal carry a credential or a sign-in, so its hook calls keep none of them.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SensitiveTool
{
    /**
     * Whether the tool class is marked as one.
     *
     * @param  class-string  $class
     * @return bool
     */
    public static function isOn(string $class): bool
    {
        return Reflector::of($class)->hasAttribute(self::class);
    }
}
