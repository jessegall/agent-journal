<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Http\AppContext\Enums\ViewerType;
use App\Http\AppContext\ViewerData;
use App\Http\Pages\Contracts\PageResolver;
use App\Models\User;
use Illuminate\Contracts\Auth\Guard;
use Override;

/**
 * The signed-in user who views the page.
 *
 * @implements PageResolver<ViewerData>
 */
final readonly class ViewerDataResolver implements PageResolver
{
    public function __construct(private Guard $guard) {}

    /**
     * The viewer's id and name.
     */
    #[Override]
    public function resolve(): ViewerData
    {
        /**
         * @var User $user
         */
        $user = $this->guard->user();

        return ViewerData::from([
            'type' => $user->is_owner ? ViewerType::Owner : ViewerType::Member,
            'id' => $user->getKey(),
            'name' => $user->name,
        ]);
    }
}
