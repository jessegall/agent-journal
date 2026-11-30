<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One place an agent may be started in: the source its files come from, the project, environment and machine it is
 * told apart by, whether it is ready, the modes it offers, and why it, its worktree or a contained start cannot be
 * chosen now.
 */
#[TypeScript]
final class ProjectLocationData extends Data
{
    /**
     * @param  list<WorkspaceMode>  $modes
     */
    public function __construct(
        public readonly ProjectSourceType $sourceType,
        public readonly string $sourceId,
        public readonly string $label,
        public readonly string $environment,
        public readonly string $machine,
        public readonly bool $isReady,
        public readonly bool $hasWorktree,
        public readonly array $modes,
        public readonly string|null $refusal,
        public readonly string|null $worktreeRefusal,
        public readonly string|null $containerRefusal,
    ) {}

    public function isUsable(): bool
    {
        return $this->isReady && $this->refusal === null;
    }

    public function labelFor(WorkspaceMode $mode): string
    {
        $files = $mode === WorkspaceMode::Direct ? 'Project files' : 'Worktree';

        return "{$this->environment} on {$this->machine} · {$files}";
    }
}
