<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Mcp\CommandTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Starts a command that keeps running while you go on, such as a server, a build or a long test run. It answers at once with the id of the process: read what it prints with processes_read, wait for its end with agents_await and stop it with processes_stop.')]
final class StartProcessTool extends CommandTool
{
    protected string $name = 'processes_start';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('A few words on what it is, such as frontend test suite.')->required(),
            'command' => $schema->string()
                ->description('The command as you would write it in the shell. It starts in your working folder.')
                ->required(),
        ];
    }

    /**
     * Makes the command that starts the process.
     */
    protected function commandFor(Request $request): Command
    {
        $data = CreateBackgroundProcessData::validateAndCreate($request->all());

        return new CreateBackgroundProcessCommand($data);
    }
}
