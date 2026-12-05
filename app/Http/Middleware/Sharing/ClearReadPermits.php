<?php

declare(strict_types=1);

namespace App\Http\Middleware\Sharing;

use App\Sharing\Support\ReadPermits;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Clears the read permits a share read issued once the read is answered, whether it was read or refused.
 */
final readonly class ClearReadPermits
{
    public function __construct(private ReadPermits $permits) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } finally {
            $this->permits->clear();
        }
    }
}
