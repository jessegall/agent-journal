<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\BrowserHandoff;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The owner's signed-in tab confirms it started the attempt the callback origin handed back, then sends the browser
 * on to the callback origin's continue step.
 */
final readonly class ChallengeController
{
    public function __invoke(string $ticket, Request $request, BrowserHandoff $handoff): Response
    {
        $owner = ActorReference::of($request->user());

        try {
            return redirect()->away($handoff->challenge($ticket, $owner->type, $owner->id, CarbonImmutable::now()));
        } catch (IntegrationAttemptRefused) {
            return SecureCallbackResponse::notFound();
        }
    }
}
