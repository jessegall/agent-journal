<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far the build of an image is: its steps, how many are done, and that in words.
 */
#[TypeScript]
final class ImageStepsData extends JournalData
{
    public function __construct(
        public readonly int $count,
        public readonly int $done,
        public readonly string $line,
    ) {}
}
