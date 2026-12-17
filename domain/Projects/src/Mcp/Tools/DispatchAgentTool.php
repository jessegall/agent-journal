<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\CommandTool;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Projects\Enums\DispatchMode;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[RequiresOptionalDomain(ProfilesDomain::class)]
#[Description('projects.mcp.tools.dispatch.description')]
final class DispatchAgentTool extends CommandTool
{
    protected string $name = 'agents_dispatch';

    protected string $command = DispatchAgentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $modes = array_column(DispatchMode::cases(), 'value');

        return [
            'profile' => $schema->string()->description(__('projects.mcp.tools.dispatch.profile'))->required(),
            'name' => $schema->string()->description(__('projects.mcp.tools.dispatch.name'))->required(),
            'work' => $schema->string()->description(__('projects.mcp.tools.dispatch.work'))->required(),
            'workspaceMode' => $schema->string()->enum($modes)->description(__('projects.mcp.tools.dispatch.mode')),
            'requestKey' => $schema->string()->description(__('projects.mcp.tools.dispatch.key')),
        ];
    }
}
