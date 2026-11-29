<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Callbacks;

use App\Http\Middleware\Connections\SecureCallbackResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * A provider sending the browser back after registration or authorization. No attempt can reach this step until the authorization phase is built, so every request is refused
 * as not found, and nothing of it is read or kept.
 */
final readonly class ProviderReturnController
{
    public function __invoke(): Response
    {
        return SecureCallbackResponse::notFound();
    }
}
