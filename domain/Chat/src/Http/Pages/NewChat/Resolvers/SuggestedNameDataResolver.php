<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Models\NumberGroup;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Enums\NumberedName;
use Domain\Chat\Resolvers\NumberGroupResolver;
use Domain\Chat\Resolvers\Scopes\NameScope;
use Illuminate\Container\Attributes\Scoped as RequestScope;
use PhpOption\Option;

/**
 * @extends PageDataResolver<string>
 */
#[RequestScope]
final class SuggestedNameDataResolver extends PageDataResolver
{
    /**
     * @param  NumberGroupResolver<Option<NumberGroup>>  $group
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped([new NameScope(NumberedName::Chat->value)])]
        private readonly NumberGroupResolver $group,

    ) {}

    protected function resolveValue(): string
    {
        $lastNumber = $this->group->resolve()->map(static fn (NumberGroup $group) => $group->last_number)->getOrElse(0);

        return NumberedName::Chat->withNumber($lastNumber + 1);
    }
}
