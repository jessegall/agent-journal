<?php

declare(strict_types=1);

namespace App\Http\Middleware\Web;

use App\Problems\Problem\ProblemAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only the journal's owner reach a problems route; anyone else gets a bare 403 that says nothing about a problem.
 */
final readonly class CheckProblemOwner
{
    public function __construct(private ProblemAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->access->isOwner(), 403);

        return $next($request);
    }
}
