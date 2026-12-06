<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Models\NumberGroup;
use App\Resolvers\Records\NumberGroupResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\NameScope;
use Domain\Chat\Enums\NumberedName;
use Illuminate\Container\Attributes\Scoped as RequestScope;

/** @extends PageDataResolver<string> */
#[RequestScope]
final class NextChatNameResolver extends PageDataResolver
{
    /** @param NumberGroupResolver<mixed> & RecordResolver<NumberGroup> $names */
    public function __construct(
        #[Scoped([new NameScope(NumberedName::Chat->value)])]
        private readonly NumberGroupResolver&RecordResolver $names,
    ) {}

    protected function resolveValue(): string
    {
        return NumberedName::Chat->withNumber($this->names->resolve()->last_number + 1);
    }
}
