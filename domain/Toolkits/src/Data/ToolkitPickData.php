<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit or a tool that can go in a toolkit, with the commands it gives.
 */
#[TypeScript]
final class ToolkitPickData extends JournalData
{
    /**
     * @param  string  $pin
     * @param  string  $name
     * @param  string  $type
     * @param  list<string>  $commands
     */
    public function __construct(
        public readonly string $pin,
        public readonly string $name,
        public readonly string $type,
        public readonly array $commands,
    ) {}
}
