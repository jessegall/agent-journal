<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\SensitiveTool;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Enums\IntegrationProvider;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('integrations.mcp.tools.create_account.description')]
final class CreateIntegrationAccountTool extends CommandTool implements SensitiveTool
{
    protected string $name = 'integrations_create';

    protected string $command = CreateIntegrationAccountCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $providers = array_column(IntegrationProvider::cases(), 'value');

        return [
            'provider' => $schema->string()->enum($providers)->description(__('integrations.mcp.tools.create_account.provider.description')),
        ];
    }
}
