<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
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
     * The most characters of a method and a path the log keeps.
     */
    /**
     * The machine routes polled every few seconds, whose quick empty answers are left out so failures and slow ones
     * stand out.
     */
    private const array POLL_PATHS = ['hooks/journal/*', 'shell-segments/*', 'terminal/sessions/sign'];

    /**
     * The slow poll ms.
     */
    private const int SLOW_POLL_MS = 1000;

    /**
     * The method limit.
     */
    private const int METHOD_LIMIT = 8;

    /**
     * The path limit.
     */
    private const int PATH_LIMIT = 512;

    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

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
        $isLeftOutPath = $request->is(...self::LEFT_OUT_PATHS) || SensitiveRoute::isSensitive($request);
        $isLeftOut = ! is_float($startedAt) || $isLeftOutPath;

        if ($isLeftOut) {
            return;
        }

        $data = self::dataOf($request, $response, $startedAt);

        if (self::isHealthyPoll($request, $response, $data)) {
            return;
        }

        $actor = $request->attributes->get(self::class.'.actor');

        $this->commands->dispatch(new RecordServedRequestCommand($data, $actor));
    }

    /**
     * What was served and how long it took, with what was sent and answered.
     */
    private static function isHealthyPoll(
        Request $request,
        HttpFoundation\Response $response,
        RecordServedRequestData $data,
    ): bool {
        $isQuickEmptyAnswer = $response->getStatusCode() === HttpFoundation\Response::HTTP_NO_CONTENT
            && $data->durationMs < self::SLOW_POLL_MS;

        return $isQuickEmptyAnswer && $request->is(...self::POLL_PATHS);
    }

    /**
     * What is recorded of the request and its response, with how long it took.
     *
     * @param  Request  $request
     * @param  HttpFoundation\Response  $response
     * @param  float  $startedAt
     * @return RecordServedRequestData
     */
    private static function dataOf(
        Request $request,
        HttpFoundation\Response $response,
        float $startedAt,
    ): RecordServedRequestData {
        $method = Str::substr($request->method(), 0, self::METHOD_LIMIT);
        $path = Str::substr(self::pathOf($request), 0, self::PATH_LIMIT);
        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        return RecordServedRequestData::new(
            method: $method,
            path: $path,
            status: $response->getStatusCode(),
            durationMs: $durationMs,
            requestHeaders: ServedContentReader::headersOf($request->headers),
            requestBody: ServedContentReader::bodyOfRequest($request),
            responseHeaders: ServedContentReader::headersOf($response->headers),
            responseBody: ServedContentReader::bodyOfResponse($response),
        );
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
