<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Http\Pages\Settings\SettingsPage;
use App\Deprecated\Http\Responses\PageActionResponder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lets a domain's page or action run only while that domain is switched on; a switched-off domain's address answers
 * the same plain 404 as one that does not exist.
 *
 * @deprecated
 */
final readonly class RequireDomain
{
    public function __construct(private DomainAvailability $domains, private PageActionResponder $responses) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $domain): Response
    {
        if ($this->domains->isEnabled($domain)) {
            return $next($request);
        }

        // A page of a switched-off area leads to its switch in Settings and says so; any other request finds nothing.
        if ($this->needsDirectResponse($request)) {
            throw new NotFoundHttpException();
        }

        $url = route(SettingsPage::GROUP_ROUTE, ['settingGroup' => DomainRegistry::switchKeyOf($domain)], false);

        return $this->responses->toWithNotice(
            $url,
            "{$domain} is switched off. Switch it on here to open its pages.",
        );
    }

    private function needsDirectResponse(Request $request): bool
    {
        return ! $request->isMethod('GET') || $request->expectsJson();
    }
}
