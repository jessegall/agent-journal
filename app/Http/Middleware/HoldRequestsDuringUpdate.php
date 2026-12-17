<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Updates\UpdateHold;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Sleep;
use Override;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request wait while an update holds the journal and serves it once the hold ends, in place of refusing it;
 * a request on an app the update stops is sent back to the front door, which passes it to the new app.
 */
final class HoldRequestsDuringUpdate extends PreventRequestsDuringMaintenance
{
    /**
     * How long, in milliseconds, a request waits between two looks at the hold.
     */
    private const int LOOK_INTERVAL = 250;

    /**
     * The longest a request waits, in milliseconds, before it is refused as before.
     */
    private const int WAIT_LIMIT = 300_000;

    /**
     * How long, in milliseconds, a handed-over request waits before it goes back, so the app has stopped taking new ones.
     */
    private const int HAND_OVER_DELAY = 500;

    public function __construct(
        Application $app,
        private readonly UpdateHold $hold,
    ) {
        parent::__construct($app);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handle($request, Closure $next): mixed
    {
        if ($this->inExceptArray($request)) {
            return parent::handle($request, $next);
        }

        $waited = 0;

        while ($this->app->maintenanceMode()->active()) {
            if ($this->hold->isHandedOver()) {
                return $this->sendBack($request);
            }

            if ($waited >= self::WAIT_LIMIT) {
                return parent::handle($request, $next);
            }

            Sleep::for(self::LOOK_INTERVAL)->milliseconds();

            $waited += self::LOOK_INTERVAL;
        }

        return $next($request);
    }

    /**
     * The answer that has the browser make the same request again, its method and body included.
     */
    private function sendBack(Request $request): Response
    {
        Sleep::for(self::HAND_OVER_DELAY)->milliseconds();

        return redirect($request->fullUrl(), Response::HTTP_TEMPORARY_REDIRECT);
    }
}
