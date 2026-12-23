<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\AppContext\AppContextData;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Models\User;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Inertia\ResponseFactory;
use Override;
use Spatie\LaravelData\Contracts\BaseData;

/**
 * Inertia's middleware for the journal's pages: the root view, and the app context every signed-in page shares.
 */
final class InertiaMiddleware extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly Guard $guard,
        private readonly Journal $journal,
        private readonly ResponseFactory $inertia,
        private readonly ReflectorFactory $reflectors,
    ) {}

    /**
     * The props every page receives: the signed-in user's app context and what the domains share.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    #[Override]
    public function share(Request $request): array
    {
        $shared = parent::share($request);

        $this->inertia->encryptHistory(self::comesFromSecureAddress($request));

        if (! $this->guard->user() instanceof User) {
            return $shared;
        }

        $this->inertia->share(AppContextData::from());

        $domainProps = $this->domainProps();

        return [...$shared, ...$domainProps];
    }

    /**
     * Whether the browser treats the journal's address as secure, https or localhost: only there can it encrypt the pages it
     * keeps, and only there does it send this header.
     */
    private static function comesFromSecureAddress(Request $request): bool
    {
        return $request->headers->has('Sec-Fetch-Site');
    }

    /**
     * The props the enabled domains share, each domain's own under their names.
     *
     * @return array<string, mixed>
     */
    private function domainProps(): array
    {
        $props = [];

        foreach ($this->journal->domains()->implementing(SharedPropsProvider::class)->make() as $domain) {
            $props = [...$props, ...array_map($this->sharedValue(...), $domain->sharedProps())];
        }

        return $props;
    }

    /**
     * What a domain shares: a data class given by its name is built, anything else stays as it is.
     */
    private function sharedValue(mixed $shared): mixed
    {
        if (is_string($shared) && $this->reflectors->isSubclassOf($shared, BaseData::class)) {
            return $shared::from();
        }

        return $shared;
    }
}
