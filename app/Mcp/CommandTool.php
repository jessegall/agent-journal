<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

/**
 * An MCP tool that runs one command as the current actor and gives back what the command gave. A tool names itself
 * <subject>_<verb> and names its command, which is filled from the tool's arguments.
 */
abstract class CommandTool extends JournalTool
{
    /**
     * The command a call of the tool runs.
     *
     * @var class-string<Command>
     */
    abstract protected string $command { get; }

    /**
     * Runs the tool's command and answers with what it gave back, as JSON, or with why it was refused.
     *
     * @param  Request  $request
     * @param  CommandBus  $commands
     * @return Response
     *
     * @throws JsonException when what the command gave back cannot be written as JSON
     */
    final public function handle(Request $request, CommandBus $commands): Response
    {
        try {
            $command = $this->commandFor($request);
            $result = $commands->dispatch($command);
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->getMessage());
        }

        $output = $this->outputOf($result);
        $json = json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return Response::text($json);
    }

    /**
     * What the tool answers with: what its command gave back, unless the tool says more.
     */
    protected function outputOf(mixed $result): mixed
    {
        return $result;
    }

    /**
     * The command filled from the tool's arguments; a tool that has to look something up for it builds it itself.
     */
    protected function commandFor(Request $request): Command
    {
        return new CommandBuilder()->build($this->command, new ToolCommandInput($request));
    }
}
