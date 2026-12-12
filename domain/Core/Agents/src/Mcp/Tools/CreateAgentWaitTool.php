<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\CreateAgentWait\CreateAgentWaitCommand;
use Domain\Core\Agents\Data\CreateAgentWaitData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Says you wait for a command you started in the background, so you may end your turn while you hold a started task. The journal wakes you when the command ends.')]
final class CreateAgentWaitTool extends CommandTool
{
    public const string NAME = 'agents_await';

    protected string $name = self::NAME;

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'command' => $schema->string()
                ->description('One command of the line you ran, exactly as you wrote it, such as npm test.')
                ->required(),
            'title' => $schema->string()->description('A few words on what it does, such as the test suite.')->required(),
        ];
    }

    /**
     * Makes the command that records the wait.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = CreateAgentWaitData::from($request->all());

        return new CreateAgentWaitCommand($actor->getKey(), $data);
    }
}
