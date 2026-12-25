<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tool in a list: its name, what it does and the address of its page.
 */
#[TypeScript]
final class HelpToolLineData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly string $href,
    ) {}
}
