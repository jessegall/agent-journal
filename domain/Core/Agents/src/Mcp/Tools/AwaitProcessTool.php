<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Enums\AwaitOutcome;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name(self::NAME)]
#[AlwaysAvailable]
#[UseWords('agents.mcp.tools.await_process.done')]
#[Description('agents.mcp.tools.await_process.description')]
final class AwaitProcessTool extends CommandTool
{
    public const string NAME = 'processes_await';

    protected string $command = AwaitProcessCommand::class;

    public function __construct(private readonly CurrentInbox $inbox) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'process' => $schema->anyOf([$schema->integer()->min(1), $schema->string()])
                ->description(__('agents.mcp.tools.await_process.process.description'))
                ->required(),
        ];
    }

    /**
     * Makes the command that records the wait.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        return new AwaitProcessCommand($request->string('process')->toString(), $this->inbox->id());
    }

    /**
     * What the agent does now: end its turn, or read a process that ended already.
     *
     * @param  AwaitOutcome  $result
     * @return string
     */
    #[Override]
    protected function outputOf(mixed $result): string
    {
        return $result->answer();
    }
}
