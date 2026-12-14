<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\GlobalStoreNode;
use Override;

/**
 * The words GLOBAL STORE.
 */
final readonly class GlobalStoreKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'GLOBAL STORE';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::topLevelLine()->withNewName('name')->withAlias('alias')->withAssignedValue('start');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return GlobalStoreNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.global_store_keyword.help');
    }
}
