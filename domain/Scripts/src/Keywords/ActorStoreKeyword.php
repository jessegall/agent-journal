<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\ActorStoreNode;
use Override;

/**
 * The words ACTOR STORE.
 */
final readonly class ActorStoreKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'ACTOR STORE';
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
        return ActorStoreNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.actor_store_keyword.help');
    }
}
