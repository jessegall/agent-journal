<?php

declare(strict_types=1);

namespace App\Http\Middleware\Web;

use App\Web\WindowStateHeader;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reads the open windows and their state from the visit's headers, which they travel in instead of the address, and
 * keeps them on the request for every page and window read it serves.
 */
final readonly class ReadWindowState
{
    public function __construct(private WindowStateHeader $windowState) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->windowState->read($request)->attachTo($request);

        return $next($request);
    }
}
