<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\CommandTool;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\CallIntegrationAction\CallIntegrationActionCommand;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/** Calls an offered integration action or prepares the change for its owner. */
#[SensitiveTool]
#[Name(OfferedActionReader::TOOL)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[Description('integrations.mcp.tools.call_action.description')]
final class CallIntegrationActionTool extends CommandTool
{
    protected string $command = CallIntegrationActionCommand::class;

    /**
     * The name of the action and everything it takes, as one object.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()
                ->description(__('integrations.mcp.tools.read_action.action.description'))
                ->required(),
            'arguments' => $schema->object()
                ->description(__('integrations.mcp.tools.call_action.arguments.description')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if ($result instanceof ActionRefused) {
            throw $result;
        }

        return parent::outputOf($result);
    }
}
