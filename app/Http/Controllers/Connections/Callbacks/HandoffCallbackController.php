<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Callbacks;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\BrowserHandoff;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\Response;

/**
 * The browser handoff of a Connect to the callback origin: it spends the handoff ticket, gives this browser the
 * attempt's cookie and sends it back to the owner's tab; a spent or unknown ticket is not found.
 */
final readonly class HandoffCallbackController
{
    public function __invoke(string $ticket, BrowserHandoff $handoff): Response
    {
        try {
            [$challenge, $cookie] = $handoff->handoff($ticket, CarbonImmutable::now());
        } catch (IntegrationAttemptRefused) {
            return SecureCallbackResponse::notFound();
        }

        return redirect()->away($challenge)->withCookie($cookie);
    }
}
