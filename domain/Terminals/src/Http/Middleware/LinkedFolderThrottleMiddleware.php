<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Middleware;

use App\Engine\Options\Option;
use Closure;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Terminals\Exceptions\FolderKeyUnknown;
use Domain\Terminals\Support\TerminalSecret;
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
     * The name the request keeps the project of its folder under.
     */
    private const string PROJECT = 'terminal-project';

    /**
     * How many requests with a key no folder holds one address may send in a minute.
     */
    private const int UNKNOWN_KEYS_PER_MINUTE = 10;

    /**
     * How long, in seconds, a count lasts.
     */
    private const int MINUTE = 60;

    public function __construct(private RateLimiter $limiter, private ProjectsApi $projects) {}

    /**
     * The project of the folder the request comes from, as found while it was counted.
     *
     * @param  Request  $request
     * @return Option<ProjectContract>
     */
    public static function projectOf(Request $request): Option
    {
        return Option::fromValue($request->attributes->get(self::PROJECT));
    }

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
        $request->attributes->set(self::PROJECT, $this->findProject($request));

        $key = (string) $request->bearerToken();
        $folder = TerminalSecret::digestOf($key);

        $this->count("terminal-{$group}:{$folder}", (int) $perMinute);

        return $next($request);
    }

    /**
     * The project of the folder that holds the request's key; one no folder holds is counted and refused.
     */
    private function findProject(Request $request): ProjectContract
    {
        $key = (string) $request->bearerToken();
        $filters = ProjectFilters::holdingFolderOf($key)->withConnectionFor($key);

        foreach ($this->projects->findMany($filters) as $project) {
            return $project;
        }

        $this->count('terminal-unknown-key:'.$request->ip(), self::UNKNOWN_KEYS_PER_MINUTE);

        throw FolderKeyUnknown::refused();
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
