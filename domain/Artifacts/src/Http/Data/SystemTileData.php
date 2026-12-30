<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One colour as a block with words on it.
 */
#[TypeScript]
final class SystemTileData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $ground,
        public readonly string $ink,
    ) {}
}
