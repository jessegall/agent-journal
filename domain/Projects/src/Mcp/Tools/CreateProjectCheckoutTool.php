<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Enums\FolderMode;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('project_checkouts_create')]
#[Description('projects.mcp.tools.checkouts_create.description')]
final class CreateProjectCheckoutTool extends CommandTool
{
    protected string $command = CreateProjectCheckoutCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $modes = array_column(FolderMode::chosen(), 'value');

        return [
            'project' => $schema->string()
                ->description(__('projects.mcp.tools.checkouts_create.project.description'))
                ->required(),
            'mode' => $schema->string()
                ->enum($modes)
                ->description(__('projects.mcp.tools.checkouts_create.mode.description'))
                ->required(),
        ];
    }
}
