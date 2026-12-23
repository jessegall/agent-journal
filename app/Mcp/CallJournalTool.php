<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\Events\ToolRefused;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Methods\CallTool;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\ToolInvoker;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;
use Override;

/**
 * Runs the tool a call names. A call with an argument the tool's schema does not name is refused before the tool runs,
 * so a tool never takes a value it does not offer.
 */
final class CallJournalTool extends CallTool
{
    public function __construct(
        private readonly UnknownArgumentReader $arguments,
        private readonly CurrentRun $run,
        private readonly Dispatcher $events,
    ) {}

    /**
     * What the tool answers, or which arguments it does not take.
     */
    #[Override]
    public function handle(JsonRpcRequest $request, ServerContext $context): Generator|JsonRpcResponse
    {
        foreach (self::toolOf($request, $context) as $tool) {
            return $this->responseOf($tool, $request, $context);
        }

        return parent::handle($request, $context);
    }

    /**
     * What the tool answers, or which arguments it does not take, once the headers of the call fit it.
     */
    private function responseOf(Tool $tool, JsonRpcRequest $request, ServerContext $context): Generator|JsonRpcResponse
    {
        foreach (Option::fromValue($context->headers) as $headers) {
            $this->validateMirroredHeaders($tool, $request, $headers);
        }

        $unknown = $this->arguments->namesIn($tool, $request->get('arguments', []));

        if ($unknown !== []) {
            return $this->refusalOf($request, $tool, $unknown);
        }

        return new ToolInvoker()->invoke($tool, $request);
    }

    /**
     * The tool the call names; none for a name no tool has.
     *
     * @param  JsonRpcRequest  $request
     * @param  ServerContext  $context
     * @return Option<Tool>
     */
    private static function toolOf(JsonRpcRequest $request, ServerContext $context): Option
    {
        $name = $request->get('name');
        $tool = $context->tools()->first(static fn (Tool $tool): bool => $tool->name() === $name);

        return Option::fromValue($tool);
    }

    /**
     * The answer that names the arguments the tool does not take, also raised for the run that called it. The run of a
     * sensitive tool keeps no name.
     *
     * @param  JsonRpcRequest  $request
     * @param  Tool  $tool
     * @param  list<string>  $unknown
     * @return JsonRpcResponse
     */
    private function refusalOf(JsonRpcRequest $request, Tool $tool, array $unknown): JsonRpcResponse
    {
        $names = implode(', ', $unknown);
        $reason = __('core.mcp.unknown_arguments', ['names' => $names]);
        $keptReason = SensitiveTool::isOn($tool::class) ? __('core.mcp.command_tool.refused') : $reason;

        foreach ($this->run->origin() as $origin) {
            $this->events->dispatch(new ToolRefused($tool->name(), $origin, $keptReason));
        }

        $content = Response::error($reason)->content()->toTool($tool);

        return JsonRpcResponse::result($request->id, [
            'content' => [$content],
            'isError' => true,
        ]);
    }
}
