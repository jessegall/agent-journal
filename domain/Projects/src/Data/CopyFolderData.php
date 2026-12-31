<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A machine by its name, with the folder it has of a project.
 */
#[TypeScript]
final class CopyFolderData extends JournalData
{
    public function __construct(
        public readonly string $machine,
        public readonly string $folder,
    ) {}
}
