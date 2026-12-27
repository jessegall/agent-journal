<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\HookEventRunner;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunEntrance;
use App\Engine\Sessions\RunSightingLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation;

/**
 * Puts the run behind a request of a driver on the request, and lets the request act as the run's actor. A request
 * without the token of an open run is refused, and so is one that names a different driver than the run is on.
 */
final readonly class ActAsDriverRun
{
    /**
     * The middleware for an address that also takes what is sent for a run after it ended, such as its last file changes.
     */
    public const string ALSO_ENDED = self::class.':'.self::ISSUED;

    /**
     * The runs that have not ended.
     */
    private const string OPEN = 'open';

    /**
     * The runs that have not ended and those that have.
     */
    private const string ISSUED = 'issued';

    /**
     * The name the run stands under in the request.
     */
    private const string RUN = 'driver_run';

    /**
     * The route value that names the driver, for an address that has it.
     */
    private const string PROVIDER_PARAMETER = 'provider';

    public function __construct(
        private RunEntrance $entrance,
        private RunSightingLog $sightings,
        private HookEventRunner $events,
    ) {}

    /**
     * The run the request was let through for.
     */
    public static function runOf(Request $request): DriverRunContract
    {
        return self::recordOf($request)->asResource();
    }

    /**
     * The record of the run the request was let through for, which the engine alone changes.
     */
    public static function recordOf(Request $request): DriverRun
    {
        return $request->attributes->get(self::RUN);
    }

    /**
     * The run whose driver sent the request; none for a request of no driver.
     *
     * @param  Request  $request
     * @return Option<DriverRun>
     */
    public static function runBehind(Request $request): Option
    {
        return Option::fromValue($request->attributes->get(self::RUN));
    }

    /**
     * Acts as the run's actor for the request, or refuses it. What the agent did before it is handled first.
     */
    public function handle(Request $request, Closure $next, string $runs = self::OPEN): HttpFoundation\Response
    {
        $token = (string) $request->bearerToken();
        $issued = DriverRun::query()->issuedToken($token);
        $run = $runs === self::ISSUED ? $issued->option() : $issued->notEnded()->option();
        $allowed = $run->filter(self::isOfDriver(?, $request));

        foreach ($allowed as $found) {
            $this->enter($request, $found);

            return $next($request);
        }

        return new Response(status: Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Has the request act as the actor of the run, once what that did before is handled.
     */
    private function enter(Request $request, DriverRun $run): void
    {
        $request->attributes->set(self::RUN, $run);

        $this->sightings->note($run->id);

        $this->events->finishAll($run->actor_id);

        $this->entrance->enter($run);
    }

    /**
     * Whether the address names the driver of the run, or no driver.
     */
    private static function isOfDriver(DriverRun $run, Request $request): bool
    {
        $provider = $request->route(self::PROVIDER_PARAMETER);

        return $provider === null || $provider === $run->providerKey();
    }
}
