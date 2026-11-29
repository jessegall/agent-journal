<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Callbacks;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\AuthorizationReturn;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A provider sending the browser back after registration or authorization. The answer is a fixed page with no
 * provider value and no outside asset; the owner's own tab shows the result. An unknown or mismatched return is not
 * found and spends nothing.
 */
final readonly class ProviderReturnController
{
    private const array PAGES = [
        AttemptPhase::AwaitingConfirmation->value => 'Connected. Go back to the journal to confirm the account.',
        AttemptPhase::Denied->value => 'Access was not granted. You can close this tab.',
    ];

    private const string OTHER_PAGE = 'The connection could not be completed. Go back to the journal for the reason.';

    public function __invoke(string $module, string $stage, Request $request, AuthorizationReturn $returns): Response
    {
        $query = array_map(strval(...), array_filter($request->query->all(), is_string(...)));

        try {
            $phase = $returns->receive($module, $stage, $query, $request->cookies->all(), CarbonImmutable::now());
        } catch (IntegrationAttemptRefused) {
            return SecureCallbackResponse::notFound();
        }

        return SecureCallbackResponse::page(self::PAGES[$phase->value] ?? self::OTHER_PAGE);
    }
}
