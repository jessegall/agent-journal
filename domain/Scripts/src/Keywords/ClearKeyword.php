<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\ClearNode;
use Override;

/**
 * The word CLEAR.
 */
final readonly class ClearKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'CLEAR';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        $stores = [
            LocalStoreKeyword::words(),
            ActorStoreKeyword::words(),
            GlobalStoreKeyword::words(),
        ];

        return KeywordSyntax::line()->withChoice('store', $stores)->withNewName('name');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return ClearNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.clear_keyword.help');
    }
}
