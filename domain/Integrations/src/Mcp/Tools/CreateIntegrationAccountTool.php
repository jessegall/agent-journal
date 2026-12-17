<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Http\Contracts\InstallationAddress;
use App\Mcp\CommandTool;
use App\Mcp\Contracts\SensitiveTool;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Data\IntegrationAccountRequestData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('integrations.mcp.tools.create_account.description')]
final class CreateIntegrationAccountTool extends CommandTool implements SensitiveTool
{
    protected string $name = 'integrations_create';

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
            'provider' => $schema->string()->enum($providers)->description(__('integrations.mcp.tools.create_account.provider.description')),
        ];
    }

    /**
     * The account's number and the link a person opens to sign in for it, never the code that signs in.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof IntegrationAccountResource);

        $href = $this->address->route('integrations.show', ['integration' => $result->id]);
        $recipient = $this->names->nameOf($result->actorId);

        return IntegrationAccountRequestData::from([
            'number' => $result->number,
            'service' => $result->serviceName,
            'href' => $href,
            'recipient' => $recipient,
            'note' => __('integrations.mcp.tools.create_account.note'),
        ]);
    }
}
