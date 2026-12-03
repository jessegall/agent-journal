<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\RequestKey;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Contracts\McpCall;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;

/**
 * A journal tool that changes something: it hands its checked arguments to one bus command and answers with the
 * receipt; a refusal of that command is the tool's refusal.
 */
#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent)]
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
        return $call->answerTool($this->name(), $request->all(), fn () => $this->writeWithinKey($request, $bus, $key));
    }

    /**
     * @return array<string, Type>
     */
    abstract protected function writeSchema(JsonSchema $schema): array;

    /**
     * @return Command<mixed>
     */
    abstract protected function command(ToolArguments $arguments): Command;

    /**
     * The tool's answer from the reply of the command it ran.
     */
    abstract protected function present(mixed $commandReply): ToolResult;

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
