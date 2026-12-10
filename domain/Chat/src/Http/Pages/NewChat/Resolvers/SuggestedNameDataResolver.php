<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Domain\Chat\Enums\NumberedName;
use Domain\Chat\Resolvers\NumberGroupResolver;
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

        #[Optional]
        private readonly NumberGroupResolver $group,

    ) {}

    protected function resolveValue(): string
    {
        $lastNumber = $this->group->named(NumberedName::Chat->value)->resolve()->map(static fn (NumberGroup $group) => $group->last_number)->getOrElse(0);

        return NumberedName::Chat->withNumber($lastNumber + 1);
    }
}
