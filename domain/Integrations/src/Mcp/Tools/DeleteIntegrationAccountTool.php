<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[Name('integrations_delete')]
#[RequiresSkill('integrations')]
#[Policy(IntegrationAccount::class, Authorize::Delete)]
#[Description('integrations.mcp.tools.delete_account.description')]
final class DeleteIntegrationAccountTool extends CommandTool
{
    protected string $command = DeleteIntegrationAccountCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'account' => $schema->string()
                ->description(__('integrations.mcp.tools.delete_account.account.description'))
                ->required(),
        ];
    }
}
