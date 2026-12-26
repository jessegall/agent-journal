<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Sessions\CallerResolver;
use App\Engine\Sessions\RunEntrance;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a call of a journal tool act as the agent that made it: the agent of the run, or the child agent its driver
 * started itself, which uses the same token. A call nobody can be proved to have made reaches no tool.
 */
final readonly class ActAsToolCaller
{
    /**
     * The method of a request that uses a tool.
     */
    private const string CALL = 'tools/call';

    public function __construct(private CallerResolver $callers, private RunEntrance $entrance) {}

    /**
     * Enters the run of the caller, or answers that the call has to be made again.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->json('method') !== self::CALL) {
            return $next($request);
        }

        $host = ActAsDriverRun::recordOf($request);
        $tool = $request->json('params.name');
        $meta = $request->json('params._meta');

        $caller = $this->callers->runOfRequest($host, is_string($tool) ? $tool : '', is_array($meta) ? $meta : []);

        foreach ($caller as $run) {
            $this->entrance->enter($run);

            return $next($request);
        }

        return self::refusalOf($request);
    }

    /**
     * The answer to a call without a known caller, as the outcome of its tool, so the agent reads what to do.
     */
    private static function refusalOf(Request $request): JsonResponse
    {
        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => $request->json('id'),
            'result' => [
                'content' => [[
                    'type' => 'text',
                    'text' => __('core.act_as_tool_caller.unknown_caller'),
                ]],
                'isError' => true,
            ],
        ]);
    }
}
