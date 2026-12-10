<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Sharing;

use App\Deprecated\Sharing\Support\ReadPermitIssuer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Clears the read permits a share read issued once the read is answered, whether it was read or refused.
 *
 * @deprecated
 */
final readonly class ClearReadPermit
{
    public function __construct(private ReadPermitIssuer $permits) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } finally {
            $this->permits->clear();
        }
    }
}
