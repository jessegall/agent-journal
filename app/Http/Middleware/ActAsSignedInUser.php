<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the signed-in user the engine's current actor for the request.
 */
final readonly class ActAsSignedInUser
{
    public function __construct(private Guard $guard, private CurrentActor $current) {}

    /**
     * Makes the signed-in user the acting actor of the request.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->guard->user();

        if ($user instanceof User) {
            $this->current->actAs($user);
        }

        return $next($request);
    }
}
