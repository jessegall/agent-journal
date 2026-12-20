<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Attributes;

use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The key a terminal screen goes by, such as install-docker.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TerminalKey
{
    public function __construct(public string $key) {}

    /**
     * What the screen goes by.
     *
     * @param  class-string|object  $menu
     * @return self
     */
    public static function of(string|object $menu): self
    {
        return Reflector::of($menu)->attribute(self::class);
    }
}
