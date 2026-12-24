<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Updates\UpdateHold;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Sleep;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Lets a request wait while an update holds the journal and serves it once the hold ends, in place of refusing it;
 * a request on an app the update stops is sent back to the front door, which passes it to the new app. One that carries
 * a password or a key is refused at once.
 */
final class HoldRequestsDuringUpdate extends PreventRequestsDuringMaintenance
{
    /**
     * The addresses that the shell scripts beside an agent call. They follow no redirect, but try an unavailable journal
     * again.
     *
     * @var list<string>
     */
    private const array SCRIPT_PATHS = [
        'file-changes',
        'hooks/*',
        'run-texts',
        'secret-values/*',
        'shell-segments/*',
        'terminal/*',
    ];

    /**
     * The address of the tools of agents. A tool that is refused fails for its agent, so its call goes back to the same
     * address until the update is over.
     */
    private const string TOOL_PATHS = 'agent/mcp/*';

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

    /**
     * How long, in seconds, a page waits before it sends a refused request again.
     */
    private const int SECONDS_UNTIL_RETRY = 1;

    public function __construct(
        Application $app,
        private readonly UpdateHold $hold,
        #[Config('octane.max_execution_time')]
        private readonly int $requestSeconds,
        private readonly Router $router,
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

        $this->assertNotSensitive($request);

        $this->waitForUpdate();

        if ($this->app->maintenanceMode()->active() && $this->goesBack($request)) {
            return $this->sendBack($request);
        }

        return parent::handle($request, $next);
    }

    /**
     * The headers of a refused request: the page may send it again after a second.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, int|string>
     */
    #[Override]
    protected function getHeaders($data): array
    {
        return [
            ...parent::getHeaders($data),
            'Retry-After' => self::SECONDS_UNTIL_RETRY,
        ];
    }

    /**
     * Refuses a request that carries a password or a key at once, so it is neither held nor sent a second time.
     */
    private function assertNotSensitive(Request $request): void
    {
        if ($this->app->maintenanceMode()->active() && SensitiveRoute::isAheadOf($request, $this->router)) {
            throw new ServiceUnavailableHttpException();
        }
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
     * Whether a request that waited goes back in place of being refused: the new app takes it over, or it calls a tool.
     */
    private function goesBack(Request $request): bool
    {
        return $this->hold->isHandedOver() || $request->is(self::TOOL_PATHS);
    }

    /**
     * The longest a request waits, in milliseconds: a margin under the time a request may run.
     */
    private function waitLimit(): int
    {
        return max(0, $this->requestSeconds * 1000 - self::LIMIT_MARGIN);
    }

    /**
     * The answer that has the caller make the same request again: a browser with its method and body included, a script
     * because the journal is unavailable for a moment.
     */
    private function sendBack(Request $request): Response
    {
        Sleep::for(self::HAND_OVER_DELAY)->milliseconds();

        if ($request->is(...self::SCRIPT_PATHS)) {
            throw new ServiceUnavailableHttpException(self::SECONDS_UNTIL_RETRY);
        }

        return redirect($request->fullUrl(), Response::HTTP_TEMPORARY_REDIRECT);
    }
}
