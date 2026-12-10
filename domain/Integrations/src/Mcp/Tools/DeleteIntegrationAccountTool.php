<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes an integration account and erases its sealed token.')]
final class DeleteIntegrationAccountTool extends CommandTool
{
    protected string $name = 'integrations_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'integration' => $schema->string()->description('The id of the integration account.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the account.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteIntegrationAccountCommand($actor->getKey(), $request->string('integration')->toString());
    }
}
