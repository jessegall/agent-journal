<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the changes of an image are sent, and the mark of its menu.
 */
#[TypeScript]
final class ImageLinksData extends JournalData
{
    public function __construct(
        public readonly string $updateHref,
        public readonly string $buildHref,
        public readonly string $saveToolHref,
        public readonly string $testToolHref,
        public readonly MenuReferenceData $contextMenu,
    ) {}
}
