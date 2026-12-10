<?php

declare(strict_types=1);

namespace Tests\Fixtures\PagePropsOwners;

use App\Deprecated\Http\Middleware\Web\HandleInertiaRequest;
use Illuminate\Http\Request;

/**
 * The Inertia middleware with one shared prop that neither the app context, a page nor a loader owns.
 */
final class SharingAnUnownedValue extends HandleInertiaRequest
{
    public const string UNOWNED = 'currentUser';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [...parent::share($request), self::UNOWNED => 'Ada'];
    }
}
