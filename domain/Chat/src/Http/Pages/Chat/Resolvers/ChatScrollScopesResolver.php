<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Chat\Data\ChatScrollScopesData;
use Domain\Chat\Http\Support\ChatScrollProps;
use Illuminate\Container\Attributes\Scoped;

/** @extends Resolver<ChatScrollScopesData> */
#[Scoped]
final class ChatScrollScopesResolver extends Resolver
{
    public function __construct(private readonly ChatScrollProps $props) {}

    protected function resolveValue(): ChatScrollScopesData
    {
        return $this->props->scopes();
    }
}
