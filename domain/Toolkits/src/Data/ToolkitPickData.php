<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit or a tool that can go in a toolkit, with where it comes from and the commands it gives.
 */
#[TypeScript]
final class ToolkitPickData extends JournalData
{
    /**
     * @param  string  $pin
     * @param  string  $name
     * @param  string  $type
     * @param  string  $source  the install step of a tool, or what a toolkit is
     * @param  list<string>  $commands
     * @param  bool  $isTool
     */
    public function __construct(
        public readonly string $pin,
        public readonly string $name,
        public readonly string $type,
        public readonly string $source,
        public readonly array $commands,
        public readonly bool $isTool,
    ) {}
}
