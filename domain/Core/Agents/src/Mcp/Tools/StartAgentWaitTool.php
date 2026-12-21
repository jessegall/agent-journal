<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\StartAgentWait\StartAgentWaitCommand;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Data\StartAgentWaitData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name(self::NAME)]
#[UseWords('agents.mcp.tools.start_wait.done')]
#[Description('agents.mcp.tools.start_wait.description')]
final class StartAgentWaitTool extends CommandTool
{
    /**
     * The name.
     */
    public const string NAME = 'agents_await';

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
                ->description(__('agents.mcp.tools.start_wait.command.description'))
                ->required(),
            'title' => $schema->string()->description(__('agents.mcp.tools.start_wait.title.description'))->required(),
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

    /**
     * What the agent does now, as recording a wait gives nothing back.
     */
    #[Override]
    protected function outputOf(mixed $result): string
    {
        return __('agents.mcp.tools.start_wait.answer');
    }
}
