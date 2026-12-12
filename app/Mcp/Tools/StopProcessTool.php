<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Stops a process that was started with processes_start, with everything it started itself.')]
final class StopProcessTool extends CommandTool
{
    protected string $name = 'processes_stop';

    protected string $command = StopProcessCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'process' => $schema->string()->description('The id of the process.')->required(),
        ];
    }
}
