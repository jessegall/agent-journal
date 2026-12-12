<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Deletes an integration account and erases its sealed token.')]
final class DeleteIntegrationAccountTool extends CommandTool
{
    protected string $name = 'integrations_delete';

    protected string $command = DeleteIntegrationAccountCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'account' => $schema->string()->description('The id of the integration account.')->required(),
        ];
    }
}
