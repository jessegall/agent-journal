<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\StartAgentWait\StartAgentWaitCommand;
use Domain\Core\Agents\CurrentInbox;
use Domain\Core\Agents\Data\StartAgentWaitData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Says you wait for a command you started detached in the shell, such as nohup npm test > /tmp/test.log 2>&1 &, so you may end your turn while you hold a started task. The journal wakes you when the command ends. Start it with the shell, not as a background task of your own program.')]
final class StartAgentWaitTool extends CommandTool
{
    public const string NAME = 'agents_await';

    protected string $name = self::NAME;

    protected string $command = StartAgentWaitCommand::class;

    public function __construct(private readonly CurrentInbox $inbox) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'command' => $schema->string()
                ->description('The command as you wrote it, such as nohup npm test; its redirections may be left out.')
                ->required(),
            'title' => $schema->string()->description('A few words on what it does, such as the test suite.')->required(),
        ];
    }

    /**
     * Makes the command that records the wait.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $data = StartAgentWaitData::from($request);

        return new StartAgentWaitCommand($data, $this->inbox->id());
    }
}
