<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Clones a repository the connected account can read, and makes a project of it once it is cloned.')]
final class CreateRepositoryImportTool extends CommandTool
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
            'account' => $schema->string()->description('The id of the connected integration account.')->required(),
            'repository' => $schema->string()->description('The repository, written owner/name.')->required(),
        ];
    }
}
