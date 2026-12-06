<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Models\NumberGroup;
use App\Resolvers\Records\NumberGroupResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\NameScope;
use Domain\Chat\Enums\NumberedName;
use Illuminate\Container\Attributes\Scoped as RequestScope;

/** @extends PageDataResolver<string> */
#[RequestScope]
#[Scoped(NumberGroup::class, [new NameScope(NumberedName::Chat->value)])]
final class NextChatNameResolver extends PageDataResolver
{
    /** @param NumberGroupResolver<NumberGroup> $names */
    public function __construct(
        #[ResolvesAs(ModelResolver::ONE)]
        private readonly NumberGroupResolver $names,
    ) {}

    protected function resolveValue(): string
    {
        return NumberedName::Chat->withNumber($this->names->resolve()->last_number + 1);
    }
}
