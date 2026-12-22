<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tool as a block of an image shows it: its name, the commands it gives, and the Dockerfile lines that install it or
 * where it comes from.
 */
#[TypeScript]
final class ImageToolData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $commands,
        public readonly string $recipe,
    ) {}
}
