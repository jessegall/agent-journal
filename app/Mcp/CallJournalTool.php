<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Container\Container;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Methods\CallTool;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\ToolInvoker;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Runs the tool a call names, and refuses a call with an argument the tool's schema does not name. A call that takes long
 * goes in the system log with its time.
 */
final class CallJournalTool extends CallTool
{
    /**
     * From how many seconds a call goes in the system log.
     */
    public const int SLOW_SECONDS = 10;

    public function __construct(
        private readonly UnknownArgumentReader $arguments,
        private readonly ToolRefusalReporter $refusals,
        private readonly LoggerInterface $log,
        private readonly ToolIndex $index,
    ) {}

    /**
     * What the tool answers, or which arguments it does not take.
     */
    #[Override]
    public function handle(JsonRpcRequest $request, ServerContext $context): Generator|JsonRpcResponse
    {
        foreach ($this->toolOf($request, $context) as $tool) {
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

        $arguments = $request->get('arguments', []);
        $unknown = $this->arguments->namesIn($tool, $arguments);

        if ($unknown !== []) {
            $reason = self::reasonOf($tool, $unknown, $this->arguments->missingIn($tool, $arguments));

            return $this->refusalOf($request, $tool, $reason);
        }

        $this->refusals->begin((array) $request->get('_meta', []));

        $startedAt = CarbonImmutable::now();

        try {
            $answer = new ToolInvoker()->invoke($tool, $request);

            if ($answer instanceof JsonRpcResponse) {
                $this->refusals->reportAnswer($tool, $answer);
            }

            return $answer;
        } finally {
            $this->logWhenSlow($tool, (int) $startedAt->diffInSeconds(CarbonImmutable::now()));
        }
    }

    /**
     * Notes the time of a call that took long.
     */
    private function logWhenSlow(Tool $tool, int $seconds): void
    {
        if ($seconds >= self::SLOW_SECONDS) {
            $this->log->warning("The tool {$tool->name()} was slow.", ['seconds' => $seconds]);
        }
    }

    /**
     * The tool the call names; none for a name no tool has. One of the journal itself is made alone, without the others.
     *
     * @param  JsonRpcRequest  $request
     * @param  ServerContext  $context
     * @return Option<Tool>
     */
    private function toolOf(JsonRpcRequest $request, ServerContext $context): Option
    {
        $name = $request->get('name');

        $own = Option::fromValue($name)
            ->filter(is_string(...))
            ->flatMap($this->index->classNamed(...))
            ->map(Container::getInstance()->make(...))
            ->filter(static fn (Tool $tool): bool => $tool->eligibleForRegistration());

        if ($own->isDefined()) {
            return $own;
        }

        $tool = $context->tools()->first(static fn (Tool $tool): bool => $tool->name() === $name);

        return Option::fromValue($tool);
    }

    /**
     * What is wrong with the arguments: also what the tool takes in their place, when it misses one.
     *
     * @param  Tool  $tool
     * @param  list<string>  $unknown
     * @param  list<string>  $missing
     * @return string
     */
    private static function reasonOf(Tool $tool, array $unknown, array $missing): string
    {
        $names = implode(', ', $unknown);

        if ($missing === []) {
            return __('core.mcp.unknown_arguments', ['names' => $names]);
        }

        return __('core.mcp.unknown_arguments_for', [
            'tool' => $tool->name(),
            'names' => $names,
            'required' => implode(', ', $missing),
        ]);
    }

    /**
     * The answer that names the arguments the tool does not take, also raised for the run that called it. The run of a
     * sensitive tool keeps no name.
     *
     * @param  JsonRpcRequest  $request
     * @param  Tool  $tool
     * @param  string  $reason
     * @return JsonRpcResponse
     */
    private function refusalOf(JsonRpcRequest $request, Tool $tool, string $reason): JsonRpcResponse
    {
        $this->refusals->report($tool, $reason);

        $content = Response::error($reason)->content()->toTool($tool);

        return JsonRpcResponse::result($request->id, [
            'content' => [$content],
            'isError' => true,
        ]);
    }
}
