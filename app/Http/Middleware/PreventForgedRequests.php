<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Override;

/**
 * Takes a form from a page of this journal by the address the browser says it came from. Without HTTPS a browser leaves
 * out the header Laravel looks for, and the token it falls back on is one cookie for all journals of a host.
 */
final class PreventForgedRequests extends PreventRequestForgery
{
    /**
     * {@inheritDoc}
     *
     * @param  Request  $request
     */
    #[Override]
    protected function hasValidOrigin($request): bool
    {
        return parent::hasValidOrigin($request) || $request->header('Origin') === $request->getSchemeAndHttpHost();
    }
}
