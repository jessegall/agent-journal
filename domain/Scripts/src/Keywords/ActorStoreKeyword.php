<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\ActorStoreNode;
use Override;

/**
 * The words ACTOR STORE.
 */
#[Keyword('ACTOR STORE', ActorStoreNode::class)]
final readonly class ActorStoreKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::topLevelLine()->withNewName()->withAlias()->withAssignedValue('start');
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.actor_store_keyword.help');
    }
}
