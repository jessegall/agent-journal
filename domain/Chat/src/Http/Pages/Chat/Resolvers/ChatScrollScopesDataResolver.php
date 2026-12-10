<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Data\ChatScrollScopesData;
use Domain\Chat\Http\Support\ChatScrollSource;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<ChatScrollScopesData>
 */
#[Scoped]
final class ChatScrollScopesDataResolver extends PageDataResolver
{
    public function __construct(private readonly ChatScrollSource $props) {}

    protected function resolveValue(): ChatScrollScopesData
    {
        return $this->props->scopes();
    }
}
