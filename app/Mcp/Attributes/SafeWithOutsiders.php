<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * A tool an agent may use while it only talks in a chat with another journal, so the words of someone from elsewhere can
 * make it do nothing else. A tool without this mark is refused there.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SafeWithOutsiders
{
    /**
     * @param  Option<string>  $chatField  the field in which the call has to name that chat, as for one that reads
     *                                     messages or answers; none for a tool that is safe whatever it is given
     */
    public function __construct(public Option $chatField = new None()) {}

    /**
     * The mark on the tool class; none for one without it.
     *
     * @param  class-string  $class
     * @return Option<self>
     */
    public static function findOn(string $class): Option
    {
        return Reflector::of($class)->findAttribute(self::class);
    }
}
