<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Keywords\LocalScopeKeyword;
use Override;

/**
 * LOCAL SCOPE, directly above an ON, with the scope that handler runs in, in place of the one of the script.
 */
final class LocalScopeNode extends DeclarationNode
{
    public function __construct(public readonly string $scope, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(LocalScopeKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->scope);
    }
}
