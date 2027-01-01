<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Domains\SharedServices;
use App\Http\Passwords\ConfirmedRequestResponse;
use App\Http\Passwords\PasswordNeeded;
use App\Http\Passwords\PasswordRule;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the request that waited for the password go on once the one that brought it has ended, with its session saved. It
 * passes the router anew, so its own middleware, access and rules decide again, and its answer is the answer.
 */
final readonly class RunConfirmedRequest
{
    /**
     * The address the password is sent to.
     */
    public const string ADDRESS = 'confirm-password';

    /**
     * The value of the header on an answer in which the password did not count.
     */
    private const string REFUSED = 'refused';

    public function __construct(private SharedServices $services) {}

    /**
     * Answers the request, or in place of a right password the request that waited for it.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is(self::ADDRESS)) {
            return $next($request);
        }

        // The router changes what it is given, such as the cookies, which it decrypts.
        $asSent = clone $request;
        $response = $next($request);

        if (! $response instanceof ConfirmedRequestResponse) {
            $response->headers->set(PasswordNeeded::HEADER, self::REFUSED);

            return $response;
        }

        $this->services->forget();

        $waiting = $response->kept->requestLike($asSent);

        PasswordRule::confirm($waiting);

        try {
            return $next($waiting);
        } finally {
            self::forgetController($waiting);
        }
    }

    /**
     * Lets go of the controller the router made for the request. Octane only does so for the request that came in, and a
     * controller that stays holds the services of a request that is over.
     */
    private static function forgetController(Request $waiting): void
    {
        $route = $waiting->route();

        if ($route instanceof Route) {
            $route->flushController();
        }
    }
}
