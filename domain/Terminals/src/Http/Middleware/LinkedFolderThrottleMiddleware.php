<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Middleware;

use Closure;
use Domain\Projects\Contracts\Projects;
use Domain\Terminals\Exceptions\FolderKeyUnknown;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Counts a linked folder's requests per minute by its key, in the group the route names, so screens that refresh never
 * use up what starting a chat needs; a request whose key no folder holds is counted by its address and refused first.
 */
final readonly class LinkedFolderThrottleMiddleware
{
    /**
     * How many requests with a key no folder holds one address may send in a minute.
     */
    private const int UNKNOWN_KEYS_PER_MINUTE = 10;

    /**
     * How long, in seconds, a count lasts.
     */
    private const int MINUTE = 60;

    public function __construct(private RateLimiter $limiter, private Projects $projects) {}

    /**
     * Refuses a request over its folder's limit for the group, or one whose key no folder holds.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @param  string  $group
     * @param  string  $perMinute
     * @return Response
     */
    public function handle(Request $request, Closure $next, string $group, string $perMinute): Response
    {
        $key = (string) $request->bearerToken();
        $isLinked = $this->projects->findByLinkKey($key)->isDefined();

        if (! $isLinked) {
            $this->count('terminal-unknown-key:'.$request->ip(), self::UNKNOWN_KEYS_PER_MINUTE);

            throw FolderKeyUnknown::refused();
        }

        $folder = hash('sha256', $key);

        $this->count("terminal-{$group}:{$folder}", (int) $perMinute);

        return $next($request);
    }

    /**
     * Counts one request under the name, refused when the minute's limit is reached.
     */
    private function count(string $name, int $perMinute): void
    {
        if ($this->limiter->tooManyAttempts($name, $perMinute)) {
            $waitSeconds = $this->limiter->availableIn($name);

            throw new TooManyRequestsHttpException($waitSeconds);
        }

        $this->limiter->hit($name, self::MINUTE);
    }
}
