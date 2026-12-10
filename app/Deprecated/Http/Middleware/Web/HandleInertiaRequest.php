<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Http\Pages\AppContext\AppContextData;
use App\Deprecated\Http\Pages\Resolvers\UserDataResolver;
use App\Deprecated\Http\Sharing\ShellPropsBuilder;
use Closure;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * The one Inertia middleware: the root view, the asset version and the app context every page receives.
 *
 * @deprecated
 */
class HandleInertiaRequest extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private readonly ShellPropsBuilder $shellProps,
        private readonly UserDataResolver $users,
        private readonly ResponseFactory $inertia,
    ) {}

    /**
     * Every page a signed-in viewer sees is kept encrypted in the browser's history, so going back after signing out
     * shows nothing private; a guest's pages are not, set on every request since the factory outlives one.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->inertia->encryptHistory($this->users->resolve()->isDefined());

        return parent::handle($request, $next);
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $shared = parent::share($request);
        $context = AppContextData::from(['request' => $request])->toArray();
        $shellProps = $this->shellProps->props();

        return [
            ...$shared,
            ...$context,
            ...$shellProps,
        ];
    }
}
