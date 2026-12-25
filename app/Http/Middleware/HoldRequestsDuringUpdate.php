<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Updates\Enums\HoldStatus;
use App\Engine\Updates\RedisProbe;
use App\Engine\Updates\UpdateHold;
use App\Engine\Updates\WaitingRequestLimit;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Sleep;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Lets a request wait while an update holds the journal or Redis restarts, and serves it after that. A request on an
 * app the update stops is sent back to the front door, which passes it to the new app, and one that carries a password
 * or a key is refused at once.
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

    /**
     * How long, in seconds, a page waits before it sends a refused request again.
     */
    private const int SECONDS_UNTIL_RETRY = 1;

    public function __construct(
        Application $app,
        private readonly UpdateHold $hold,
        private readonly RedisProbe $redis,
        private readonly WaitingRequestLimit $waiting,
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

        $status = $this->look();

        if ($status->isNot(HoldStatus::Open)) {
            $this->assertNotSensitive($request);

            $status = $this->waitWhile($status);
        }

        return match ($status) {
            HoldStatus::Open => parent::handle($request, $next),
            HoldStatus::Held => $this->endHold($request, $next),
            HoldStatus::WithoutRedis => $this->refuseForNow($request),
        };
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
        if (SensitiveRoute::isAheadOf($request, $this->router)) {
            throw new ServiceUnavailableHttpException();
        }
    }

    /**
     * Ends the wait of a request that an update still holds: it goes back, or is refused as Laravel refuses one.
     *
     * @param  Request  $request
     * @param  Closure  $next
     * @return mixed
     */
    private function endHold(Request $request, Closure $next): mixed
    {
        if ($this->goesBack($request)) {
            return $this->sendBack($request);
        }

        return parent::handle($request, $next);
    }

    /**
     * Whether the journal can serve a request now.
     */
    private function look(): HoldStatus
    {
        $status = $this->redis->status();

        // The hold of an update can be kept in Redis, so it is read only while Redis runs.
        if ($status->is(HoldStatus::Open) && $this->app->maintenanceMode()->active()) {
            return HoldStatus::Held;
        }

        return $status;
    }

    /**
     * Waits while the journal cannot serve the request, and gives what it found last. Without Redis only so many
     * requests wait, as each keeps the app from serving another.
     */
    private function waitWhile(HoldStatus $status): HoldStatus
    {
        if ($status->isNot(HoldStatus::WithoutRedis)) {
            return $this->waitOn($status);
        }

        foreach ($this->waiting->take() as $lock) {
            try {
                return $this->waitOn($status);
            } finally {
                $lock->close();
            }
        }

        return $status;
    }

    /**
     * Waits until the journal serves requests again, the new version takes them over, or the request waited too long.
     */
    private function waitOn(HoldStatus $status): HoldStatus
    {
        $waited = 0;

        while ($status->isNot(HoldStatus::Open) && $this->canWaitOn($waited)) {
            Sleep::for(self::LOOK_INTERVAL)->milliseconds();

            [$status, $lookTime] = Benchmark::value($this->look(...));

            $waited += self::LOOK_INTERVAL + (int) $lookTime;
        }

        return $status;
    }

    /**
     * Whether a request that waited so many milliseconds waits on.
     */
    private function canWaitOn(int $waited): bool
    {
        return $waited < $this->waitLimit() && ! $this->hold->isHandedOver();
    }

    /**
     * Has the caller come back in a moment: a tool of an agent, and a request on an app the update stops, goes to the
     * same address again, and anyone else gets that the journal is unavailable.
     */
    private function refuseForNow(Request $request): Response
    {
        if ($this->goesBack($request)) {
            return $this->sendBack($request);
        }

        throw new ServiceUnavailableHttpException(self::SECONDS_UNTIL_RETRY);
    }

    /**
     * Whether a request that waited goes back in place of being refused: the new app takes it over, or it calls a tool.
     */
    private function goesBack(Request $request): bool
    {
        return $this->hold->isHandedOver() || $this->isToolCall($request);
    }

    /**
     * Whether an agent calls one of its tools with the request. A tool that is refused fails for its agent, so its call
     * goes back to the same address until the update is over.
     */
    private function isToolCall(Request $request): bool
    {
        return ToolRoute::isAheadOf($request, $this->router);
    }

    /**
     * The longest a request waits, in milliseconds: a margin under the time a request may run.
     */
    private function waitLimit(): int
    {
        return max(0, $this->requestSeconds * 1000 - self::LIMIT_MARGIN);
    }

    /**
     * The answer that has the caller make the same request again: a browser and a tool with the method and body included, a
     * program that follows no redirect because the journal is unavailable for a moment.
     */
    private function sendBack(Request $request): Response
    {
        Sleep::for(self::HAND_OVER_DELAY)->milliseconds();

        if (! $this->isToolCall($request) && MachineRoute::isAheadOf($request, $this->router)) {
            throw new ServiceUnavailableHttpException(self::SECONDS_UNTIL_RETRY);
        }

        return redirect($request->fullUrl(), Response::HTTP_TEMPORARY_REDIRECT);
    }
}
