<?php

declare(strict_types=1);

namespace App\Http\Middleware\Web;

use App\Http\Responses\PageActionAnswers;
use App\Support\Bootstrap\Contracts\Domains\DomainAvailability;
use App\Support\DomainRegistry;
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
    public function __construct(private DomainAvailability $domains, private PageActionAnswers $answers) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $domain): Response
    {
        if ($this->domains->isEnabled($domain)) {
            return $next($request);
        }

        // A page of a switched-off area leads to its switch in Settings and says so; any other request finds nothing.
        if (! $request->isMethod('GET') || $request->expectsJson()) {
            throw new NotFoundHttpException();
        }

        $url = route('settings.settings', ['section' => DomainRegistry::switchKeyOf($domain)], false);

        return $this->answers->toWithNotice(
            $url,
            "{$domain} is switched off. Switch it on here to open its pages.",
        );
    }
}
