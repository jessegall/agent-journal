<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\SensitiveTool;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('integrations.mcp.tools.delete_account.description')]
final class DeleteIntegrationAccountTool extends CommandTool implements SensitiveTool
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
            'account' => $schema->string()->description(__('integrations.mcp.tools.delete_account.account.description'))->required(),
        ];
    }
}
