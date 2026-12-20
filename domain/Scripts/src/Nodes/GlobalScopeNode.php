<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Keywords\GlobalScopeKeyword;
use Override;

/**
 * GLOBAL SCOPE with the scope every handler of the script runs in, unless it names its own.
 */
final class GlobalScopeNode extends DeclarationNode
{
    public function __construct(public readonly string $scope, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(GlobalScopeKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->scope);
    }
}
