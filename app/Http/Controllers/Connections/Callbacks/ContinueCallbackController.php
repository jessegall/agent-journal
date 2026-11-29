<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Callbacks;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\BrowserHandoff;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The continue step on the callback origin: with the attempt's own cookie it opens the provider's consent; a spent
 * ticket or another browser's cookie is not found.
 */
final readonly class ContinueCallbackController
{
    public function __invoke(string $ticket, Request $request, BrowserHandoff $handoff): Response
    {
        try {
            return redirect()->away($handoff->continue($ticket, $request->cookies->all(), CarbonImmutable::now()));
        } catch (IntegrationAttemptRefused) {
            return SecureCallbackResponse::notFound();
        }
    }
}
