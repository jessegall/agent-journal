<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\LocalStoreNode;
use Override;

/**
 * The words LOCAL STORE.
 */
final readonly class LocalStoreKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'LOCAL STORE';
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
        return LocalStoreNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.local_store_keyword.help');
    }
}
