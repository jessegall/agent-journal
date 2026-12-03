<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actors\Contracts\CurrentActor;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Dtos\RecordedRequest;
use App\Http\Requests\Log\RequestLogRetention;
use App\Http\Requests\Log\RequestMask;
use App\Http\Responses\LoaderProps;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\Reads\Dtos\ReadCounts;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The first middleware of every request: it times the request and counts what it read and, once the response has gone
 * out, keeps it in the rolling request log with its secrets masked, so no request waits on the log.
 */
final readonly class RecordRequests
{
    private const string STARTED_AT = 'journal.request_log.started_at';

    private const string ACTOR = 'journal.request_log.actor';

    private const string READS = 'journal.request_log.reads';

    public function __construct(
        private CurrentActor $actors,
        private ReadMeter $meter,
        private RequestMask $mask,
        private RequestLogRetention $retention,
        private ExceptionHandler $exceptions,
        private Dispatcher $events,
        #[Config('journal.request_log.body_character_limit')]
        private int $bodyLimit,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::STARTED_AT, hrtime(true));
        $label = $request->method().' '.$this->mask->path('/'.ltrim($request->path(), '/'));
        $measurement = $this->meter->measure($label, fn (): Response => $next($request));
        $request->attributes->set(self::READS, $measurement->counts);
        $request->attributes->set(self::ACTOR, $this->actors->hasActor() ? $this->actors->actor() : null);

        return $measurement->measuredOutput;
    }

    /**
     * Runs after the response was sent, so the write never holds the request. A write that fails is reported and goes
     * no further: on a long-running worker an escaping failure would leave the next request without its actor.
     */
    public function terminate(Request $request, Response $response): void
    {
        $startedAt = $request->attributes->get(self::STARTED_AT);
        $reads = $request->attributes->get(self::READS);

        if (! is_int($startedAt) || ! $reads instanceof ReadCounts) {
            return;
        }

        $durationMs = intdiv(hrtime(true) - $startedAt, 1_000_000);

        try {
            $actor = $request->attributes->get(self::ACTOR);

            $recordedRequest = RecordedRequest::of(
                $request,
                $response,
                $durationMs,
                $reads,
                $actor,
                $this->mask,
                $this->bodyLimit,
            );

            RequestLogEntry::create($recordedRequest);

            $this->retention->prune();

            if (! $this->readsRequestLog($request)) {
                $this->events->dispatch(new PageDataChanged(PageData::RequestLog));
            }
        } catch (Throwable $failure) {
            $this->exceptions->report($failure);
        }
    }

    private function readsRequestLog(Request $request): bool
    {
        $loader = (string) $request->header(LoaderProps::HEADER);
        $props = explode(',', (string) $request->header(Header::PARTIAL_ONLY));

        return str_starts_with($loader, 'settings.request-log')
            || in_array(PageData::RequestLog->value, $props, true);
    }
}
