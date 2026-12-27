<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Attributes;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * A journal tool that reads, writes or runs something outside the journal, so it counts as that and not as a tool of
 * the journal.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ToolUse
{
    /**
     * The input of such a tool that names its file.
     */
    public const string FILE = 'file_path';

    public function __construct(public ToolType $type) {}

    /**
     * What the tool class does; none for a tool of the journal alone.
     *
     * @param  class-string  $class
     * @return Option<ToolType>
     */
    public static function of(string $class): Option
    {
        return Reflector::of($class)->findAttribute(self::class)->map(static fn (self $use): ToolType => $use->type);
    }
}
