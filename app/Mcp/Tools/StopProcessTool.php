<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Stops a process that was started with processes_start, with everything it started itself.')]
final class StopProcessTool extends CommandTool
{
    protected string $name = 'processes_stop';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'process' => $schema->string()->description('The id of the process.')->required(),
        ];
    }

    /**
     * Makes the command that stops the process.
     */
    protected function commandFor(Request $request): Command
    {
        return new StopProcessCommand($request->string('process')->toString());
    }
}
