<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\Option;
use App\Engine\RequestLog\Queries\QueryRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records the queries of each request while a user has that switched on.
 */
final readonly class RequestQueryRecorder
{
    public function __construct(private QueryRecorder $recorder) {}

    /**
     * Handles the request between the start and the end of its record.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->recorder->start();

        try {
            return $next($request);
        } finally {
            $route = $request->route();
            $name = Option::fromValue($route?->getName())->getOrElse($request->path());

            $details = [
                'type' => 'request',
                'method' => $request->method(),
                'only' => (string) $request->header('X-Inertia-Partial-Data', ''),
            ];

            $this->recorder->finish($name, $details);
        }
    }
}
