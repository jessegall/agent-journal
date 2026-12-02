<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actors\Contracts\CurrentActor;
use App\Models\Requests\RequestLogEntry;
use App\Requests\RequestLogRetention;
use App\Requests\RequestMask;
use App\Requests\Values\RecordedRequest;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The first middleware of every request: it times the request and, once the response has gone out, keeps it in the
 * rolling request log with its secrets masked, so no request waits on the log.
 */
final readonly class RecordRequests
{
    private const string STARTED_AT = 'journal.request_log.started_at';

    private const string ACTOR = 'journal.request_log.actor';

    public function __construct(
        private CurrentActor $actors,
        private RequestMask $mask,
        private RequestLogRetention $retention,
        #[Config('journal.request_log.body_character_limit')]
        private int $bodyLimit,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::STARTED_AT, hrtime(true));
        $response = $next($request);
        $request->attributes->set(self::ACTOR, $this->actors->hasActor() ? $this->actors->actor() : null);

        return $response;
    }

    /**
     * Runs after the response was sent, so the write never holds the request.
     */
    public function terminate(Request $request, Response $response): void
    {
        $startedAt = $request->attributes->get(self::STARTED_AT);

        if (! is_int($startedAt)) {
            return;
        }

        $durationMs = intdiv(hrtime(true) - $startedAt, 1_000_000);
        RequestLogEntry::create(RecordedRequest::of(
            $request,
            $response,
            $durationMs,
            $request->attributes->get(self::ACTOR),
            $this->mask,
            $this->bodyLimit,
        ));
        $this->retention->prune();
    }
}
