<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a visit to the sign-in page on to the setup while the journal has no user.
 */
final readonly class SendToSetupWithoutUser
{
    /**
     * The setup path.
     */
    private const string SETUP_PATH = 'setup';

    public function __construct(private Redirector $redirect) {}

    /**
     * Sends every request to the setup page while the journal has no user.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isSetup = $request->is(self::SETUP_PATH);

        if ($this->isSetupOrHasUser($isSetup)) {
            return $next($request);
        }

        return $this->redirect->to('/'.self::SETUP_PATH);
    }

    /**
     * Whether the request is for the setup or a user exists.
     */
    private function isSetupOrHasUser(bool $isSetup): bool
    {
        return $isSetup || User::query()->exists();
    }
}
