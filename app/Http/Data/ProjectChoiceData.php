<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project to start a chat in: its option, and which workspaces it offers; the project folder is not offered while
 * another agent works in it, and a separate copy not for a project without Git.
 */
#[TypeScript]
final class ProjectChoiceData extends JournalData
{
    public function __construct(
        public readonly CreationOptionData $option,
        public readonly bool $isFolderOffered = true,
        public readonly bool $isCopyOffered = true,
    ) {}
}
