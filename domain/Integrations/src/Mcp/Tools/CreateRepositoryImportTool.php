<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\SensitiveTool;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('integrations.mcp.tools.create_repository_import.description')]
final class CreateRepositoryImportTool extends CommandTool implements SensitiveTool
{
    protected string $name = 'integrations_import';

    protected string $command = CreateRepositoryImportCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'account' => $schema->string()->description(__('integrations.mcp.tools.create_repository_import.account.description'))->required(),
            'repository' => $schema->string()->description(__('integrations.mcp.tools.create_repository_import.repository.description'))->required(),
        ];
    }
}
