<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\ClearNode;
use Override;

/**
 * The word CLEAR.
 */
#[Keyword('CLEAR', ClearNode::class)]
final readonly class ClearKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        $stores = [
            Keyword::of(LocalStoreKeyword::class)->words,
            Keyword::of(ActorStoreKeyword::class)->words,
            Keyword::of(GlobalStoreKeyword::class)->words,
        ];

        return KeywordSyntax::line()->withChoice('store', $stores)->withNewName();
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.clear_keyword.help');
    }
}
