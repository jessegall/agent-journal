<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('project_backups_restore')]
#[Description('projects.mcp.tools.backups_restore.description')]
#[Policy(Project::class, Authorize::Update)]
final class RestoreProjectBackupTool extends CommandTool
{
    protected string $command = RestoreProjectBackupCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()
                ->description(__('projects.mcp.tools.backups_create.project.description'))
                ->required(),
            'backup' => $schema->string()
                ->description(__('projects.mcp.tools.backups_restore.backup.description'))
                ->required(),
        ];
    }
}
