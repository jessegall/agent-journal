<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use App\Bus\Enums\CommandEntry;
use App\Support\Reflection\Reflector;
use Attribute;
use PhpOption\Option;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RunContext
{
    public function __construct(public CommandEntry $entry, public string $reason) {}

    /**
     * @param  class-string  $source
     * @return Option<self>
     */
    public static function ofHandler(string $source): Option
    {
        $context = Reflector::of($source)->attributes(self::class)->first();

        if ($context->isDefined()) {
            return $context;
        }

        return HandledBy::declarationOf($source)
            ->flatMap(fn (Reflector $handler) => $handler->attributes(self::class)->first());
    }
}
