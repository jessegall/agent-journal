<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Projects;

use App\Deprecated\Projects\Data\ProjectData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\View\Projects\LinkedFolderSection;

/**
 * The project a page shows: who it is and the state of its folder, which tells what the page offers.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectHeaderData extends Data
{
    public function __construct(
        public readonly ProjectData $project,
        public readonly bool $hasReadyFolder,
        public readonly bool $isDisconnectable,
        public readonly LinkedFolderSection|Optional $linkedFolder,
        public readonly bool $isWritable,
        public readonly bool $allowsWorktrees,
        public readonly string|null $worktreeDiagnostic,
    ) {}
}
