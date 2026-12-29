<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Domains\Events\QueryRemembered;
use App\Engine\Domains\QueryCaller;
use Closure;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

/**
 * Watches one call of the journal with all that follows it, and says what went wrong: an exception nobody saw, or the
 * same query over and over.
 */
final class CallGuard
{
    /**
     * How often one call may ask the same: more than this reads its records one at a time.
     */
    public const int MOST_ALIKE = 10;

    /**
     * How deep one job may start another before it counts as one that never ends.
     */
    private const int DEEPEST_JOB = 25;

    private bool $isWatching = false;

    /**
     * The names of the jobs that run now, each started by the one before it.
     *
     * @var list<string>
     */
    private array $running = [];

    /**
     * How often each query was asked, by its text.
     *
     * @var array<string, int>
     */
    private array $asked = [];

    /**
     * @var list<string>
     */
    private array $faults = [];

    public function __construct(Dispatcher $events)
    {
        $events->listen(QueryExecuted::class, fn (QueryExecuted $query) => $this->count($query->sql));
        $events->listen(QueryRemembered::class, fn (QueryRemembered $query) => $this->count($query->sql));
        $events->listen(JobProcessing::class, fn (JobProcessing $job) => $this->enter($job->job->resolveName()));
        $events->listen(JobProcessed::class, fn () => array_pop($this->running));
        $events->listen(JobExceptionOccurred::class, function (JobExceptionOccurred $job): void {
            array_pop($this->running);
            $this->note($job->exception);
        });
        $events->listen(MessageLogged::class, $this->takeLogged(...));
    }

    /**
     * What the call gives, while it is watched.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $call
     * @return TResult
     */
    public function during(Closure $call): mixed
    {
        $this->isWatching = true;
        $this->asked = [];
        $this->running = [];

        try {
            return $call();
        } finally {
            $this->isWatching = false;
        }
    }

    /**
     * What went wrong since this was asked last, one line each.
     *
     * @return list<string>
     */
    public function takeFaults(): array
    {
        $faults = array_values(array_unique($this->faults));
        $this->faults = [];

        return $faults;
    }

    /**
     * The failure in one line, with the line of the journal's own code it comes from.
     */
    public static function lineOf(Throwable $failure): string
    {
        $own = array_find(
            [['file' => $failure->getFile(), 'line' => $failure->getLine()], ...$failure->getTrace()],
            static fn (array $frame): bool => preg_match(
                '#^(app/(?!Engine/(Domains|Bus|Options|Data)/)|domain/)#',
                self::pathIn($frame),
            ) === 1,
        );

        $place = $own === null ? "{$failure->getFile()}:{$failure->getLine()}" : self::pathIn($own).":{$own['line']}";
        $message = self::shapeOf($failure->getMessage());

        $sent = $failure instanceof ValidationException
            ? ' of '.Str::limit((string) json_encode($failure->validator->getData()), 200)
            : '';

        return class_basename($failure).": {$message}{$sent} at {$place}";
    }

    /**
     * The message without what differs at each run, so the same fault of two calls reads the same.
     */
    private static function shapeOf(string $message): string
    {
        $withoutIds = Str::replaceMatches('/\b0[0-9a-hjkmnp-tv-z]{25}\b/', 'ID', Str::squish($message));
        $withoutLongTexts = Str::replaceMatches('/x{50,}/', 'xx', $withoutIds);

        return Str::limit(Str::replaceMatches('/ \(Connection: \w+, .*?SQL: /', ' (', $withoutLongTexts), 300);
    }

    /**
     * The path of the frame from the folder of the project.
     *
     * @param  array<string, mixed>  $frame
     * @return string
     */
    private static function pathIn(array $frame): string
    {
        return Str::after($frame['file'] ?? '', dirname(__DIR__, 3).'/');
    }

    private function count(string $sql): void
    {
        if (! $this->isWatching) {
            return;
        }

        // A list with one value and one with ten are the same query.
        $shape = Str::replaceMatches('/\?(?:, \?)+/', '?', $sql);
        $times = ($this->asked[$shape] ?? 0) + 1;
        $this->asked[$shape] = $times;

        if ($times === self::MOST_ALIKE + 1) {
            $place = QueryCaller::place()->getOrElse('unknown');
            $query = Str::limit($shape, 300);
            $path = self::pathToHere();

            $this->faults[] = 'asked the same more than '.self::MOST_ALIKE." times at {$place}: {$query} by {$path}";
        }
    }

    /**
     * The files of the domains that led to the query, the nearest first, each with its line.
     */
    private static function pathToHere(): string
    {
        $places = [];

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $path = self::pathIn($frame);

            if (str_starts_with($path, 'domain/') || str_starts_with($path, 'app/Http/')) {
                $places[$path] ??= basename($path, '.php').":{$frame['line']}";
            }
        }

        return implode(' < ', array_slice($places, 0, 6));
    }

    /**
     * Notes the job that starts, and stops a chain of jobs that has no end.
     */
    private function enter(string $job): void
    {
        $this->running[] = $job;

        if ($this->isWatching && count($this->running) > self::DEEPEST_JOB) {
            $last = implode(' > ', array_map(class_basename(...), array_slice($this->running, -4)));

            throw new LogicException("Jobs start each other without an end: {$last}");
        }
    }

    private function takeLogged(MessageLogged $log): void
    {
        if (! $this->isWatching || ! in_array($log->level, ['error', 'critical', 'alert', 'emergency'], true)) {
            return;
        }

        $failure = $log->context['exception'] ?? null;

        if ($failure instanceof Throwable) {
            $this->note($failure);

            return;
        }

        $this->faults[] = "logged {$log->level}: ".Str::limit($log->message, 300);
    }

    private function note(Throwable $failure): void
    {
        if ($this->isWatching) {
            $this->faults[] = self::lineOf($failure);
        }
    }
}
