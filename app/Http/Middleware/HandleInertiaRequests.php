<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Domains\DomainRegistry;
use App\Http\AppContext\AppContextData;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Models\User;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Inertia's middleware for the journal's pages: the root view, and the app context every signed-in page shares.
 */
final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(private readonly Guard $guard, private readonly DomainRegistry $domains) {}

    /**
     * The props every page receives: the signed-in user's app context and what the domains share.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $shared = parent::share($request);

        if (! $this->guard->user() instanceof User) {
            return $shared;
        }

        $context = AppContextData::from([]);

        $contextProps = $context->props();
        $domainProps = $this->domainProps();

        return [...$shared, ...$contextProps, ...$domainProps];
    }

    /**
     * The props the enabled domains share, each domain's own under their names.
     *
     * @return array<string, mixed>
     */
    private function domainProps(): array
    {
        $props = [];

        foreach ($this->domains->domains() as $domain) {
            if ($domain instanceof SharedPropsProvider) {
                $props = [...$props, ...$domain->sharedProps()];
            }
        }

        return $props;
    }
}
