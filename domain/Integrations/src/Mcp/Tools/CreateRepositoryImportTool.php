<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Engine\Options\Option;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatOwnerAccountReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[Name('integrations_import')]
#[RequiresSkill('integrations')]
#[Policy(IntegrationAccount::class, Authorize::Use)]
#[Description('integrations.mcp.tools.create_repository_import.description')]
final class CreateRepositoryImportTool extends CommandTool
{
    protected string $command = CreateRepositoryImportCommand::class;

    public function __construct(
        private readonly ChatOwnerAccountReader $ownerAccounts,
        private readonly CurrentActor $current,
    ) {}

    /**
     * Which chat of the turn closes the account, in place of the policy's plain refusal.
     */
    #[Override]
    protected function reasonAgainst(Command $command): Option
    {
        assert($command instanceof CreateRepositoryImportCommand);

        return $this->ownerAccounts->refusalOfUse($this->current->actor(), $command->accountId);
    }

    /**
     * The id of the import, and that its outcome comes by itself.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        return [
            'id' => $result->id,
            'next' => __('integrations.mcp.tools.create_repository_import.answer'),
        ];
    }

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'account' => $schema->string()
                ->description(__('integrations.mcp.tools.create_repository_import.account.description'))
                ->required(),
            'repository' => $schema->string()
                ->description(__('integrations.mcp.tools.create_repository_import.repository.description'))
                ->required(),
            'branch' => $schema->string()
                ->description(__('integrations.mcp.tools.create_repository_import.branch.description')),
        ];
    }
}
