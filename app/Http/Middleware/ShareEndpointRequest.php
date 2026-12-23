<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Requests\RecordRequest;
use App\Http\Support\EndpointRequestReader;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hands whoever asks for the base request of an address, such as a layout or a data resolver, the request of the endpoint
 * that is open, so one request is made and validated once.
 */
final readonly class ShareEndpointRequest
{
    /**
     * The bases nobody asks for by themselves.
     */
    private const array SHARED_BASES = [RecordRequest::class, FormRequest::class];

    public function __construct(private Container $app, private EndpointRequestReader $requests) {}

    /**
     * Passes the request on with the endpoint's own request standing in for the ones it extends.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bases = $this->shareOwnRequestOf($request);

        try {
            return $next($request);
        } finally {
            array_walk($bases, $this->stopSharing(...));
        }
    }

    /**
     * Has the endpoint's own request stand in for each request it extends, and gives those.
     *
     * @return list<class-string<FormRequest>>
     */
    private function shareOwnRequestOf(Request $request): array
    {
        $bases = [];

        foreach ($this->requests->requestOf($request->route()) as $own) {
            foreach (class_parents($own) as $base) {
                if (in_array($base, self::SHARED_BASES, true)) {
                    break;
                }

                $this->app->alias($own, $base);

                $bases[] = $base;
            }
        }

        return $bases;
    }

    /**
     * Has the base request made as itself again, for a next page in the same process: a new binding takes the stand-in
     * away, and without that binding its class decides how it is made.
     *
     * @param  class-string<FormRequest>  $base
     */
    private function stopSharing(string $base): void
    {
        $this->app->bind($base);
        $this->app->offsetUnset($base);
    }
}
