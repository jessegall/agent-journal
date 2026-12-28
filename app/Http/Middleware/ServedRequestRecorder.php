<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Health\TerminalRequestCounter;
use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Enums\ServedRequestType;
use App\Http\Support\MachineRoute;
use App\Http\Support\SensitiveRoute;
use App\Http\Support\ServedContentReader;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation;

/**
 * Records each request the journal served, with how long it took, once the response is sent.
 */
final readonly class ServedRequestRecorder
{
    /**
     * The paths of requests that only report to the journal itself.
     *
     * @var list<string>
     */
    private const array LEFT_OUT_PATHS = ['_boost/browser-logs', 'up'];

    /**
     * What the live connection of an open page calls by itself, which holds nobody up.
     */
    private const string LIVE_SIGN_IN_PATHS = 'broadcasting/*';

    /**
     * From how long on a request nobody asked for is kept. The quick good ones are left out, so failures and slow ones
     * stand out.
     */
    private const int SLOW_MS = 1000;

    /**
     * The most characters of a method and a path the log keeps.
     */
    private const int METHOD_LIMIT = 8;

    private const int PATH_LIMIT = 512;

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private TerminalRequestCounter $terminals,
    ) {}

    /**
     * Handles the request, and leaves its start time for the record made at the end.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $request->attributes->set(self::class, microtime(true));

        try {
            return $next($request);
        } finally {
            $request->attributes->set(self::class.'.actor', $this->current->acting());
        }
    }

    /**
     * Records the request once its response is sent.
     */
    public function terminate(Request $request, HttpFoundation\Response $response): void
    {
        $startedAt = $request->attributes->get(self::class);

        if (! is_float($startedAt) || self::isLeftOut($request)) {
            return;
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        $this->countForTerminal($request, $durationMs);

        $needsNoRecord = self::isGoodPoll($request, $response) || self::isGoodReload($request, $response);

        if ($needsNoRecord && $durationMs < self::SLOW_MS) {
            return;
        }

        $data = self::dataOf($request, $response, $durationMs);

        $this->commands->dispatch(
            new RecordServedRequestCommand($data, $request->attributes->get(self::class.'.actor')),
        );
    }

    /**
     * Whether no request to the address is kept.
     */
    private static function isLeftOut(Request $request): bool
    {
        return $request->is(...self::LEFT_OUT_PATHS) || SensitiveRoute::isSensitive($request);
    }

    /**
     * Counts the request for the terminal that made it, and how long it took unless it waits for work by itself.
     */
    private function countForTerminal(Request $request, int $durationMs): void
    {
        if (! PolledRoute::isOfTerminal($request)) {
            return;
        }

        foreach (ActAsDriverRun::runBehind($request) as $run) {
            $this->terminals->count($run->actor_id);
        }

        if (! PolledRoute::waitsForWork($request)) {
            $this->terminals->countTime($durationMs);
        }
    }

    /**
     * Whether the request is a poll that was answered with nothing.
     */
    private static function isGoodPoll(Request $request, HttpFoundation\Response $response): bool
    {
        return $response->getStatusCode() === HttpFoundation\Response::HTTP_NO_CONTENT && PolledRoute::isReached($request);
    }

    /**
     * Whether an open page read something again by itself and got it.
     */
    private static function isGoodReload(Request $request, HttpFoundation\Response $response): bool
    {
        return $request->isMethod('GET') && $response->isSuccessful() && RecordActorSign::isAutomatic($request);
    }

    /**
     * What is recorded of the request and its response, with how long it took.
     *
     * @param  Request  $request
     * @param  HttpFoundation\Response  $response
     * @param  int  $durationMs
     * @return RecordServedRequestData
     */
    private static function dataOf(
        Request $request,
        HttpFoundation\Response $response,
        int $durationMs,
    ): RecordServedRequestData {
        $method = Str::substr($request->method(), 0, self::METHOD_LIMIT);
        $path = Str::substr(self::pathOf($request), 0, self::PATH_LIMIT);

        return RecordServedRequestData::new(
            method: $method,
            path: $path,
            status: $response->getStatusCode(),
            durationMs: $durationMs,
            requestHeaders: ServedContentReader::headersOf($request->headers),
            requestBody: ServedContentReader::bodyOfRequest($request),
            responseHeaders: ServedContentReader::headersOf($response->headers),
            responseBody: ServedContentReader::bodyOfResponse($response),
            type: self::typeOf($request),
        );
    }

    /**
     * Who the request was for, as its route says.
     */
    private static function typeOf(Request $request): ServedRequestType
    {
        return match (true) {
            PolledRoute::isReached($request) => ServedRequestType::Poll,
            self::isMadeByProgram($request) => ServedRequestType::Program,
            default => ServedRequestType::Page,
        };
    }

    /**
     * Whether a program made the request, or the live connection of a page.
     */
    private static function isMadeByProgram(Request $request): bool
    {
        return ToolRoute::isReached($request)
            || MachineRoute::isReached($request)
            || $request->is(self::LIVE_SIGN_IN_PATHS);
    }

    /**
     * The path of the request, with the journal tool it calls after it.
     */
    private static function pathOf(Request $request): string
    {
        $path = '/'.ltrim($request->path(), '/');
        $toolName = $request->json('params.name');

        if ($request->json('method') === 'tools/call' && is_string($toolName)) {
            return "{$path}#{$toolName}";
        }

        return $path;
    }
}
