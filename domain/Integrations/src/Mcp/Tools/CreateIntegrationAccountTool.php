<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Enums\IntegrationProvider;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use PhpOption\None;

#[Description('Creates an account that waits for its token; the answer holds the line that connects it.')]
final class CreateIntegrationAccountTool extends CommandTool
{
    protected string $name = 'integrations_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        $providers = array_column(IntegrationProvider::cases(), 'value');

        return [
            'provider' => $schema->string()->enum($providers)->description('The service. GitHub when left out.'),
        ];
    }

    /**
     * Builds the command that creates the account.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $provider = $request->string('provider', IntegrationProvider::Github->value)->toString();
        $data = new CreateIntegrationAccountData(IntegrationProvider::from($provider), None::create());

        return new CreateIntegrationAccountCommand($actor->getKey(), $data);
    }
}
