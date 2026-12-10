<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\RequestKey;
use App\Deprecated\Mcp\Contracts\McpCall;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalTool;

/**
 * A journal tool that changes something: it hands its checked arguments to one bus command and answers with the
 * receipt; a refusal of that command is the tool's refusal.
 *
 * @deprecated
 */
abstract class JournalWriteTool extends JournalTool
{
    final public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->writeSchema($schema),
            'request_key' => $schema->string()->max(RequestKey::LONGEST)->required(),
        ];
    }

    /**
     * Runs the command a call of the tool builds under the call's request key, so a repeated call gets its first reply.
     */
    final public function handle(Request $request, CommandBus $bus, RequestKey $key, McpCall $call): ResponseFactory
    {
        return $call->replyTool($this->name(), $request->all(), fn () => $this->writeWithinKey($request, $bus, $key));
    }

    /**
     * @return array<string, Type>
     */
    abstract protected function writeSchema(JsonSchema $schema): array;

    /**
     * @return Command<mixed>
     */
    abstract protected function command(ToolArgumentSet $arguments): Command;

    /**
     * The tool's answer from the reply of the command it ran: an Option of its result, None for a command that
     * returns nothing.
     *
     * @param  Option<mixed>  $commandReply
     */
    abstract protected function present(Option $commandReply): ToolResult;

    private function writeWithinKey(Request $request, CommandBus $bus, RequestKey $key): ToolResult
    {
        $arguments = $this->arguments($request);

        $requestKey = $arguments->text('request_key');

        return $key->within(
            $requestKey,
            fn () => $this->present($bus->run($this->command($arguments))),
        );
    }
}
