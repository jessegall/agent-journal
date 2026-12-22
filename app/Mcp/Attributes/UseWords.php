<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The text that says what a call of a journal tool did, such as Read the overview, for a tool whose name does not read
 * as those words by itself.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class UseWords
{
    public function __construct(public string $textKey) {}

    /**
     * The words of the tool class; none for a tool named well enough.
     *
     * @param  class-string  $class
     * @return Option<string>
     */
    public static function of(string $class): Option
    {
        return Reflector::of($class)->findAttribute(self::class)->map(
            static fn (self $words): string => __($words->textKey),
        );
    }
}
