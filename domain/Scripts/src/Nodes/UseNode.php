<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Keywords\UseKeyword;
use Override;

/**
 * USE with the group whose names it makes known by their last part, such as Journal.Inboxes.Events.
 */
final class UseNode extends DeclarationNode
{
    public function __construct(public readonly string $group, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(UseKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->group);
    }
}
