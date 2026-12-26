<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Dto\IntegrationAccountRequest;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[Name('integrations_create')]
#[RequiresSkill('integrations')]
#[Description('integrations.mcp.tools.create_account.description')]
final class CreateIntegrationAccountTool extends CommandTool
{
    protected string $command = CreateIntegrationAccountCommand::class;

    public function __construct(
        private readonly InstallationAddress $address,
        private readonly ActorNameReader $names,
        private readonly IntegrationRegistry $services,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $providers = $this->services->keys();

        return [
            'provider' => $schema->string()
                ->enum($providers)
                ->description(__('integrations.mcp.tools.create_account.provider.description')),
        ];
    }

    /**
     * The account's id and the link a user opens to sign in for it, never the code that signs in.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof IntegrationAccountResource);

        return new IntegrationAccountRequest(
            id: $result->id,
            service: $result->serviceName,
            href: $this->address->route('integrations.show', ['integration' => $result->id]),
            recipient: $this->names->nameOf($result->actorId),
            note: __('integrations.mcp.tools.create_account.note'),
        );
    }
}
