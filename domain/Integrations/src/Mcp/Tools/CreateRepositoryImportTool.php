<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Clones a repository the connected account can read, and makes a project of it once it is cloned.')]
final class CreateRepositoryImportTool extends CommandTool
{
    protected string $name = 'integrations_import';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'integration' => $schema->string()->description('The id of the connected integration account.')->required(),
            'repository' => $schema->string()->description('The repository, written owner/name.')->required(),
        ];
    }

    /**
     * Builds the command that creates the import.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $repository = $request->string('repository')->toString();
        $data = CreateRepositoryImportData::validateAndCreate(['repository' => $repository]);
        $accountId = $request->string('integration')->toString();

        return new CreateRepositoryImportCommand($actor->getKey(), $accountId, $data);
    }
}
