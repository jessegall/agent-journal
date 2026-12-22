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
        foreach ($this->requests->requestOf($request->route()) as $own) {
            foreach (class_parents($own) as $base) {
                if (in_array($base, self::SHARED_BASES, true)) {
                    break;
                }

                $this->app->alias($own, $base);
            }
        }

        return $next($request);
    }
}
