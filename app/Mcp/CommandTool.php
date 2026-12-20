<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Mcp\Contracts\SensitiveTool;
use App\Mcp\Events\ToolRefused;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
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
     * Runs the tool's command and answers with what it gave back, or with why it was refused, which it also raises for
     * the run that called it.
     *
     * @param  Request  $request
     * @param  CommandBus  $commands
     * @param  CurrentRun  $run
     * @param  Dispatcher  $events
     * @return Response
     *
     * @throws JsonException when what the command gave back cannot be written as JSON
     */
    final public function handle(Request $request, CommandBus $commands, CurrentRun $run, Dispatcher $events): Response
    {
        try {
            $result = $commands->dispatch($this->commandFor($request));
        } catch (DomainRefusal $refusal) {
            foreach ($run->origin() as $origin) {
                $events->dispatch(new ToolRefused($this->name(), $origin, $this->keptReasonOf($refusal)));
            }

            return Response::error($refusal->getMessage());
        }

        return self::responseOf($this->outputOf($result));
    }

    /**
     * Why the call was refused, as it may be kept; a sensitive tool's own reason only reaches the agent that called it.
     */
    private function keptReasonOf(DomainRefusal $refusal): string
    {
        if ($this instanceof SensitiveTool) {
            return __('core.mcp.command_tool.refused');
        }

        return $refusal->getMessage();
    }

    /**
     * The response that gives a sentence as it is and anything else as JSON.
     *
     * @param  mixed  $output
     * @return Response
     *
     * @throws JsonException when the output cannot be written as JSON
     */
    private static function responseOf(mixed $output): Response
    {
        if (is_string($output)) {
            return Response::text($output);
        }

        $json = json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return Response::text($json);
    }

    /**
     * What the tool answers with: what its command gave back, or that it is done when that is nothing, unless the tool
     * says more.
     */
    protected function outputOf(mixed $result): mixed
    {
        return $result ?? __('core.mcp.command_tool.done');
    }

    /**
     * The command filled from the tool's arguments; a tool that has to look something up for it builds it itself.
     */
    protected function commandFor(Request $request): Command
    {
        $types = Container::getInstance()->make(RecordTypeRegistry::class);

        return new CommandBuilder()->build($this->command, new ToolCommandInput($request, $types));
    }

    /**
     * The id of the record an argument names, by its number or by its id.
     *
     * @param  Request  $request
     * @param  string  $argument
     * @param  class-string<RootModel>  $class
     * @return string
     */
    protected function recordIdIn(Request $request, string $argument, string $class): string
    {
        $types = Container::getInstance()->make(RecordTypeRegistry::class);
        $given = $request->string($argument)->toString();

        return $types->idOf($class, $given);
    }
}
