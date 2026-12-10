<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Support;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Http\Commands\RecordRequest\RecordRequestCommand;
use App\Deprecated\Http\Requests\Log\Dtos\RecordedRequest;
use App\Deprecated\Http\Requests\Log\RequestLogReading;
use App\Deprecated\Http\Requests\Log\RequestMask;
use App\Deprecated\Support\Reads\Contracts\ReadMeter;
use App\Deprecated\Support\Reads\Dtos\ReadCount;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The first middleware of every request: it times the request and counts what it read and, once the response has gone
 * out, keeps it in the rolling request log with its secrets masked, so no request waits on the log.
 *
 * @deprecated
 */
#[DispatchesCommand(RecordRequestCommand::class)]
final readonly class RecordRequest
{
    private const string STARTED_AT = 'journal.request_log.started_at';

    private const string ACTOR = 'journal.request_log.actor';

    private const string READS = 'journal.request_log.reads';

    public function __construct(
        private CurrentActor $actors,
        private ReadMeter $meter,
        private RequestMask $mask,
        private ExceptionHandler $exceptions,
        private JournalCommandDispatcher $commands,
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

        if ($this->hasMissingReadTiming($startedAt, $reads)) {
            return;
        }

        $durationMs = intdiv(hrtime(true) - $startedAt, 1_000_000);

        try {
            $this->record($request, $response, $durationMs, $reads);
        } catch (Throwable $failure) {
            $this->exceptions->report($failure);
        }
    }

    private function record(Request $request, Response $response, int $durationMs, ReadCount $reads): void
    {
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

        $isLogRead = RequestLogReading::isMarked($request);

        $this->commands->run(RecordRequestCommand::WORK, new RecordRequestCommand($recordedRequest, $isLogRead));
    }

    /**
     * @phpstan-assert-if-false =int $startedAt
     * @phpstan-assert-if-false =\App\Support\Reads\Dtos\ReadCount $reads
     */
    private function hasMissingReadTiming(mixed $startedAt, mixed $reads): bool
    {
        return ! is_int($startedAt) || ! $reads instanceof ReadCount;
    }
}
