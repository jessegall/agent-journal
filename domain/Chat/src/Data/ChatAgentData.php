<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent of a chat as its menu shows it: its name, its driver's mark, its driver and model, and its page.
 */
#[TypeScript]
final class ChatAgentData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly DriverMarkData $mark,
        public readonly string $line,
        public readonly string $href,
    ) {}
}
