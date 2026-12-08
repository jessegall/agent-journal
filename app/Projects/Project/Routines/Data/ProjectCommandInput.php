<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Data\Attributes\Rules\ExternalId;
use App\Projects\Dtos\FolderOperation;
use App\Projects\Dtos\Support\ProjectCloneRequest;
use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use App\Projects\Project\Routines\Enums\ProjectCommandType;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One run of the project manager on an export: what it runs, with which arguments, and the receipt it answers with.
 */
final class ProjectCommandInput extends Data implements RoutineData
{
    /**
     * @param  list<string>  $arguments  what the manager's script takes, in order
     */
    public function __construct(
        #[Ulid]
        public readonly string $operationId,
        #[ExternalId('the export folder')]
        public readonly string $exportId,
        public readonly ProjectCommandType $type,
        public readonly array $arguments,
        public readonly string|null $credentialGeneration = null,
    ) {}

    public static function forClone(ProjectCloneRequest $request): self
    {
        $operationId = $request->operationId;

        return new self($operationId, $request->exportId, ProjectCommandType::Clone, [$operationId], $request->generation);
    }

    public static function forGit(ProjectFolder $folder): self
    {
        $operationId = (string) Str::ulid();

        return new self($operationId, $folder->export_id, ProjectCommandType::ObserveGit, [$operationId, '.']);
    }

    /**
     * Prepares or inspects the folder's export for the generation and operation it holds.
     */
    public static function forFolder(ProjectFolder $folder, ProjectFolderOperationType $type): self
    {
        $operation = $folder->operation;
        $arguments = self::folderArguments($type, $operation);

        return new self($operation->operationId, $folder->export_id, ProjectCommandType::PrepareFolder, $arguments);
    }

    /**
     * Makes or removes the worktree in the folder's export.
     *
     * @param  list<string>  $extra  what the action takes beyond the worktree, such as a new checkout's commit
     */
    public static function forWorktree(ProjectFolder $folder, ProjectWorktree $tree, string $action, array $extra = []): self
    {
        $arguments = [
            $action,
            $folder->id,
            $tree->operation_id,
            $tree->id,
            $tree->branch,
            $tree->relative_path,
            ...$extra,
        ];

        return new self($tree->operation_id, $folder->export_id, ProjectCommandType::Worktree, $arguments);
    }

    /**
     * What names the command's run: its type, its first argument and its operation.
     */
    public function subject(): string
    {
        return implode(':', [$this->type->value, $this->arguments[0] ?? '', $this->operationId]);
    }

    public function isClone(): bool
    {
        return $this->type === ProjectCommandType::Clone;
    }

    /**
     * @return list<string>
     */
    private static function folderArguments(ProjectFolderOperationType $type, FolderOperation $operation): array
    {
        return [
            $type->value,
            $operation->folderId,
            $operation->operationId,
            (string) $operation->generation,
        ];
    }
}
