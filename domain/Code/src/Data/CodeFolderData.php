<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the folders the editor can show: the copy an agent works in, or the project's own.
 */
#[TypeScript]
final class CodeFolderData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $address,
        public readonly bool $isShown,
    ) {}
}
