<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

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
        return LocalScopeKeyword::words();
    }

    #[Override]
    public function summary(): string
    {
        return $this->scope;
    }
}
