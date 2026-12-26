<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[RequiresSkill('toolkits')]
#[Name('toolkit_builds_retry')]
#[Description('toolkits.mcp.tools.retry.description')]
final class RetryToolkitBuildTool extends CommandTool
{
    protected string $command = RetryToolkitBuildCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'build' => $schema->string()->description(__('toolkits.mcp.tools.retry.build'))->required(),
            'version' => $schema->integer()->description(__('toolkits.mcp.tools.retry.version')),
        ];
    }
}
