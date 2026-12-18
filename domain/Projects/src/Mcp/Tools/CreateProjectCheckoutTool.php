<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Projects\Enums\FolderMode;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('projects.mcp.tools.checkouts_create.description')]
final class CreateProjectCheckoutTool extends CommandTool
{
    protected string $name = 'project_checkouts_create';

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
