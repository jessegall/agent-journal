<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('project_backups_create')]
#[Description('projects.mcp.tools.backups_create.description')]
final class CreateProjectBackupTool extends CommandTool
{
    protected string $command = CreateProjectBackupCommand::class;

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
        ];
    }
}
