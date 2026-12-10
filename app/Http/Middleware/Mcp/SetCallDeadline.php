<?php

declare(strict_types=1);

namespace App\Http\Middleware\Mcp;

use App\Mcp\Dtos\JsonRpcId;
use App\Sessions\Contracts\AgentCallContext;
use App\Sessions\Exceptions\AgentContextMissing;
use App\States\Engine\Enums\RefusalCode;
use App\Support\ContainerScope;
use App\Support\StackOperationDeadline;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives an MCP call its deadline: at most 15 seconds from entry and 19 seconds from when the agent signed it, shared by
 * every lock wait and statement; a call already past it is refused. It reads the agent context when it handles the
 * call, since the kernel builds route middleware again after the response.
 *
 * @deprecated
 */
final readonly class SetCallDeadline
{
    private const int ENTRY_MILLISECONDS = 15_000;

    private const int SIGNED_MILLISECONDS = 19_000;

    private const int SERVER_ERROR = -32000;

    public function __construct(private ContainerScope $scope, private AgentCallContext $calls) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $issuedAt = $this->calls->context()->getOrThrow(AgentContextMissing::forRequest())->call->issuedAt;

        $signedUntil = $issuedAt->addMilliseconds(self::SIGNED_MILLISECONDS);
        $signedLeft = (int) CarbonImmutable::now()->diffInMilliseconds($signedUntil, false);

        $deadline = new StackOperationDeadline(min(self::ENTRY_MILLISECONDS, $signedLeft));

        if ($deadline->hasRunOut()) {
            return $this->expired($request);
        }

        return $this->scope->with(StackOperationDeadline::class, $deadline, fn (): Response => $next($request));
    }

    private function expired(Request $request): JsonResponse
    {
        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => JsonRpcId::idIn($request->getContent()),
            'error' => [
                'code' => self::SERVER_ERROR,
                'message' => 'The call reached the journal after its deadline and was not run; send it again.',
                'data' => [
                    'code' => RefusalCode::DeadlineExpired->value,
                    'retryable' => RefusalCode::DeadlineExpired->isRetryable(),
                ],
            ],
        ], Response::HTTP_REQUEST_TIMEOUT);
    }
}
