<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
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
     * Acts as the run's actor for the request, or refuses it.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $run = DriverRun::query()->withToken((string) $request->bearerToken())->option();
        $allowed = $run->filter(self::isOfDriver(?, $request));

        foreach ($allowed as $found) {
            $request->attributes->set(self::RUN, $found);

            $this->sightings->note($found->id);

            $this->entrance->enter($found);

            return $next($request);
        }

        return new Response(status: Response::HTTP_UNAUTHORIZED);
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
