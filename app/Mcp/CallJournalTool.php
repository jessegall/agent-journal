<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Extensions\MissingToolReader;
use App\Engine\Options\Option;
use App\Engine\States\StackRefusalReader;
use App\Mcp\Contracts\AddsRemark;
use App\Mcp\Contracts\KeepsAnswer;
use App\Mcp\Data\ConfirmData;
use App\Mcp\Dto\KeptCall;
use App\Mcp\Tools\ConfirmTool;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Container\Container;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Methods\CallTool;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Support\ValidationMessages;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs the tool a call names, after its question when it asks first, and refuses an argument the tool's schema does not
 * name. A call that takes long goes in the system log with its time.
 */
final class CallJournalTool extends CallTool
{
    /**
     * From how many seconds a call goes in the system log.
     */
    public const int SLOW_SECONDS = 10;

    public function __construct(
        private readonly UnknownArgumentReader $arguments,
        private readonly MisfitArgumentReader $misfits,
        private readonly ToolRefusalReporter $refusals,
        private readonly LoggerInterface $log,
        private readonly ToolIndex $index,
        private readonly ConfirmationQuestions $questions,
        private readonly KeptCallCache $calls,
        private readonly StackRefusalReader $stack,
        private readonly MissingToolReader $missing,
        private readonly ToolFailureResponder $failures,
        private readonly ConfirmTool $confirm,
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

        foreach (Option::fromValue($request->get('name'))->filter(is_string(...)) as $name) {
            return $this->missingResponseOf($request, $name);
        }

        return parent::handle($request, $context);
    }

    /**
     * The error for a tool the server does not have, also raised for the run that called it.
     */
    private function missingResponseOf(JsonRpcRequest $request, string $name): JsonRpcResponse
    {
        $reason = $this->missing->reasonFor($name)->getOrElse(__('core.mcp.unavailable_tool', ['tool' => $name]));

        $this->refusals->begin((array) $request->get('_meta', []));

        $this->refusals->reportMissing($name, $reason);

        return JsonRpcResponse::error($request->id, -32602, $reason);
    }

    /**
     * What the tool answers, or which arguments it does not take or as what, once the headers of the call fit it.
     */
    private function responseOf(Tool $tool, JsonRpcRequest $request, ServerContext $context): Generator|JsonRpcResponse
    {
        foreach (Option::fromValue($context->headers) as $headers) {
            $this->validateMirroredHeaders($tool, $request, $headers);
        }

        $arguments = $request->get('arguments', []);
        $unknown = $this->arguments->namesIn($tool, $arguments);

        if ($unknown !== []) {
            $reason = self::reasonOf($tool, $unknown, $this->misfits->missingFrom($tool, $arguments));

            return $this->refusalOf($request, $tool, $reason);
        }

        $missing = $this->misfits->missingFrom($tool, $arguments);

        if ($missing !== []) {
            $names = implode(', ', $missing);

            return $this->refusalOf($request, $tool, __('core.mcp.missing_arguments', ['names' => $names]));
        }

        $misfits = $this->misfits->typesFor($tool, $arguments);

        if ($misfits !== []) {
            return $this->refusalOf($request, $tool, self::misfitReasonOf($misfits));
        }

        $this->refusals->begin((array) $request->get('_meta', []));

        try {
            return $this->answerOf($tool, $request, $context, $arguments);
        } catch (Throwable $failure) {
            return $this->errorOf($request, $tool, $this->failures->responseTo($tool, $failure));
        }
    }

    /**
     * What the call answers once its arguments fit: the question of the tool, or what the tool gives.
     *
     * @param  Tool  $tool
     * @param  JsonRpcRequest  $request
     * @param  ServerContext  $context
     * @param  array<string, mixed>  $arguments
     * @return Generator|JsonRpcResponse
     */
    private function answerOf(
        Tool $tool,
        JsonRpcRequest $request,
        ServerContext $context,
        array $arguments,
    ): Generator|JsonRpcResponse {
        if ($tool instanceof ConfirmTool) {
            return $this->confirmedResponseOf($tool, $request, $context);
        }

        // A call no hook named, such as one with the run's own key, is judged here while the agent is held.
        foreach ($this->stack->heldRefusalOf($tool->name(), $arguments) as $reason) {
            return $this->refusalOf($request, $tool, $reason);
        }

        foreach ($this->questions->responseBefore($tool, $arguments) as $response) {
            return $this->resultOf($request, $tool, $response);
        }

        return $this->invoke($tool, $request);
    }

    /**
     * Runs the call journal_confirm goes on with, as any call once the states of the agent allow that tool now.
     */
    private function confirmedResponseOf(
        ConfirmTool $confirm,
        JsonRpcRequest $request,
        ServerContext $context,
    ): Generator|JsonRpcResponse {
        try {
            $data = ConfirmData::validateAndCreate($request->get('arguments', []));
        } catch (ValidationException $failure) {
            return $this->refusalOf($request, $confirm, ValidationMessages::from($failure));
        }

        foreach ($confirm->callFor($data, $this->calls) as $call) {
            return $this->keptResponseOf($call, $data->answer, $request, $context);
        }

        return $this->refusalOf($request, $confirm, __('core.mcp.confirmation.gone'));
    }

    /**
     * Runs the kept call, and has its tool keep the answer once it went through.
     */
    private function keptResponseOf(
        KeptCall $call,
        string $answer,
        JsonRpcRequest $request,
        ServerContext $context,
    ): Generator|JsonRpcResponse {
        $params = [
            ...$request->params,
            'name' => $call->tool,
            'arguments' => $call->arguments,
        ];

        $kept = new JsonRpcRequest($request->id, $request->method, $params);

        // The server bound the request of journal_confirm, which the kept tool would read its arguments from.
        Container::getInstance()->instance('mcp.request', $kept->toRequest());

        foreach ($this->toolOf($kept, $context) as $tool) {
            foreach ($this->stack->refusalOf($tool->name(), $call->arguments) as $reason) {
                return $this->refusalOf($kept, $tool, $reason);
            }

            $response = $this->invoke($tool, $kept);

            if ($tool instanceof KeepsAnswer && $response instanceof JsonRpcResponse && self::isDone($response)) {
                $tool->keepAnswer(new Request($call->arguments), $answer);
            }

            return $response;
        }

        return $this->refusalOf($request, $this->confirm, __('core.mcp.confirmation.gone'));
    }

    /**
     * Whether the answer of a tool is no error.
     */
    private static function isDone(JsonRpcResponse $response): bool
    {
        return Arr::get($response->toArray(), 'result.isError') !== true;
    }

    /**
     * Runs the tool, and notes what it refused and a call that took long.
     */
    private function invoke(Tool $tool, JsonRpcRequest $request): Generator|JsonRpcResponse
    {
        $startedAt = CarbonImmutable::now();

        try {
            $answer = new JournalToolInvoker($tool, $this->failures)->invoke($tool, $request);

            if (! $answer instanceof JsonRpcResponse) {
                return $answer;
            }

            $this->refusals->reportAnswer($tool, $answer);

            return $this->remarked($tool, $request, $answer);
        } finally {
            $this->logWhenSlow($tool, (int) $startedAt->diffInSeconds(CarbonImmutable::now()));
        }
    }

    /**
     * The answer with the tool's line below it, when the call went through and the tool has one to add.
     */
    private function remarked(Tool $tool, JsonRpcRequest $request, JsonRpcResponse $answer): JsonRpcResponse
    {
        if (! $tool instanceof AddsRemark || ! self::isDone($answer)) {
            return $answer;
        }

        foreach ($tool->remarkFor(new Request((array) $request->get('arguments', []))) as $remark) {
            $result = Arr::array($answer->toArray(), 'result');

            $result['content'][] = Response::text($remark)->content()->toTool($tool);

            return JsonRpcResponse::result($request->id, $result);
        }

        return $answer;
    }

    /**
     * The answer that stands in place of running the tool.
     */
    private function resultOf(JsonRpcRequest $request, Tool $tool, Response $response): JsonRpcResponse
    {
        if ($response->isError()) {
            return $this->refusalOf($request, $tool, (string) $response->content());
        }

        return JsonRpcResponse::result($request->id, ['content' => [$response->content()->toTool($tool)]]);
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
     * Says which type each argument has to be.
     *
     * @param  array<string, string>  $misfits
     * @return string
     */
    private static function misfitReasonOf(array $misfits): string
    {
        $words = [];

        foreach ($misfits as $name => $type) {
            $words[] = "{$name} ({$type})";
        }

        return __('core.mcp.misfit_arguments', ['names' => implode(', ', $words)]);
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

        return $this->errorOf($request, $tool, Response::error($reason));
    }

    /**
     * The result that gives an error answer of the tool.
     */
    private function errorOf(JsonRpcRequest $request, Tool $tool, Response $response): JsonRpcResponse
    {
        return JsonRpcResponse::result($request->id, [
            'content' => [$response->content()->toTool($tool)],
            'isError' => true,
        ]);
    }
}
