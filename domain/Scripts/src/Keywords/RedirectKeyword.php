<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Actors\UserActorType;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\KeywordSyntax;
use Domain\Scripts\Nodes\RedirectNode;
use Override;

/**
 * The word REDIRECT.
 */
#[Keyword('REDIRECT', RedirectNode::class, UserActorType::class)]
final readonly class RedirectKeyword implements ScriptKeyword
{
    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withName('page')->withValue();
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.redirect_keyword.help');
    }
}
