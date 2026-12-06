<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Models\NumberGroup;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Enums\NumberedName;
use Domain\Chat\Resolvers\NumberGroupResolver;
use Domain\Chat\Resolvers\Scopes\NameScope;
use Illuminate\Container\Attributes\Scoped as RequestScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(NumberGroup::class, [
    new NameScope(NumberedName::Chat->value),
])]

// ----------[ Class ]----------

/** @extends PageDataResolver<string> */

#[RequestScope]
final class SuggestedNameResolver extends PageDataResolver
{
    /**
     * @param  NumberGroupResolver<NumberGroup>  $group
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private readonly NumberGroupResolver $group,

    ) {}

    protected function resolveValue(): string
    {
        return NumberedName::Chat->withNumber($this->group->resolve()->last_number + 1);
    }
}
