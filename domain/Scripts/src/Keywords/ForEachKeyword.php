<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\ForEachNode;
use Override;

/**
 * The words FOR EACH.
 */
final readonly class ForEachKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'FOR EACH';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::block()->withNewName('name')->withList('list');
    }

    #[Override]
    public function recipients(): array
    {
        return [];
    }

    #[Override]
    public function node(): string
    {
        return ForEachNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.for_each_keyword.help');
    }
}
