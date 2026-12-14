<?php

declare(strict_types=1);

namespace Domain\Scripts\Keywords;

use App\Engine\Actors\UserActorType;
use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\KeywordSyntax;
use Domain\Scripts\Nodes\RedirectNode;
use Override;

/**
 * The word REDIRECT.
 */
final readonly class RedirectKeyword implements ScriptKeyword
{
    #[Override]
    public static function words(): string
    {
        return 'REDIRECT';
    }

    #[Override]
    public function syntax(): KeywordSyntax
    {
        return KeywordSyntax::line()->withName('page')->withValue('value');
    }

    #[Override]
    public function recipients(): array
    {
        return [
            UserActorType::class,
        ];
    }

    #[Override]
    public function node(): string
    {
        return RedirectNode::class;
    }

    #[Override]
    public function help(): string
    {
        return __('scripts.keywords.redirect_keyword.help');
    }
}
