<?php

declare(strict_types=1);

namespace App\Http\Middleware\Connections;

use App\Connections\Integrations\CallbackAddress;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only GET and HEAD requests to the configured callback host reach a callback route; any other host or method is
 * refused as not found, before a route or a parameter of it is read.
 */
final readonly class GuardCallbackRequest
{
    private const array METHODS = [
        'GET',
        'HEAD',
    ];

    public function __construct(
        #[Config('journal.integrations.callback_origin')]
        private string $callbackOrigin,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $isOwnHost = $this->callbackOrigin !== ''
            && strtolower($request->getHost()) === CallbackAddress::at($this->callbackOrigin)->host();

        if (! $isOwnHost || ! in_array($request->getMethod(), self::METHODS, true)) {
            return SecureCallbackResponse::notFound();
        }

        return $next($request);
    }
}
