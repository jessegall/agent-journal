<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Updates\UpdateHold;
use Closure;
use Illuminate\Container\Attributes\Config;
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
     * How much sooner than the request time limit, in milliseconds, a held request is refused, so it is answered as
     * unavailable and never cut off as an error.
     */
    private const int LIMIT_MARGIN = 5_000;

    /**
     * How long, in milliseconds, a handed-over request waits before it goes back, so the app has stopped taking new ones.
     */
    private const int HAND_OVER_DELAY = 500;

    public function __construct(
        Application $app,
        private readonly UpdateHold $hold,
        #[Config('octane.max_execution_time')]
        private readonly int $requestSeconds,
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

        $this->waitForUpdate();

        if ($this->app->maintenanceMode()->active() && $this->hold->isHandedOver()) {
            return $this->sendBack($request);
        }

        return parent::handle($request, $next);
    }

    /**
     * Waits until the app is back, the new version takes the requests over, or the request may wait no longer.
     */
    private function waitForUpdate(): void
    {
        $waited = 0;

        while ($this->isHeld($waited)) {
            Sleep::for(self::LOOK_INTERVAL)->milliseconds();

            $waited += self::LOOK_INTERVAL;
        }
    }

    /**
     * Whether a request that waited so many milliseconds waits on.
     */
    private function isHeld(int $waited): bool
    {
        return $waited < $this->waitLimit() && $this->app->maintenanceMode()->active() && ! $this->hold->isHandedOver();
    }

    /**
     * The longest a request waits, in milliseconds: a margin under the time a request may run.
     */
    private function waitLimit(): int
    {
        return max(0, $this->requestSeconds * 1000 - self::LIMIT_MARGIN);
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
