<?php

declare(strict_types=1);

namespace App\Http\Middleware\Web;

use App\Bootstrap\Contracts\Domains\DomainAvailability;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lets a domain's page or action run only while that domain is switched on; a switched-off domain's address answers
 * the same plain 404 as one that does not exist.
 */
final readonly class RequireDomain
{
    public function __construct(private DomainAvailability $domains) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $domain): Response
    {
        if (! $this->domains->isEnabled($domain)) {
            throw new NotFoundHttpException();
        }

        return $next($request);
    }
}
