<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Middleware;

use App\Http\Middleware\SecurityHeaderMiddleware;
use Closure;
use Domain\Demos\Contracts\DemoRuns;
use Domain\Demos\Support\DemoAddress;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the page that opens a demo send its form to the demo's one address and check it, and has the browser send that
 * address the origin of the journal the form comes from.
 */
final readonly class OpenDemoHeaders
{
    public function __construct(private DemoRuns $runs) {}

    /**
     * Sets what the page may reach and which address it gives away.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // The demo's address is named only on the page itself, so for who may not see it the demo looks unknown.
        if ($response->isSuccessful()) {
            $this->allow($request);
        }

        // The demo takes a one-time code only with the journal's origin, which this rule makes the browser send to other sites.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }

    /**
     * Lets the page reach the address of its demo.
     */
    private function allow(Request $request): void
    {
        foreach ($this->runs->findBySlug((string) $request->route('slug')) as $run) {
            $origin = DemoAddress::originOf($run->hostName);

            SecurityHeaderMiddleware::alsoSendFormsTo($request, "{$origin}/_journal/open");
            SecurityHeaderMiddleware::alsoConnectTo($request, "{$origin}/_journal/check");
        }
    }
}
