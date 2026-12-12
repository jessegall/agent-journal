<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;

/**
 * One named value of a DISPATCH.
 */
final readonly class ArgumentNode implements Node
{
    public function __construct(public string $name, public OperandNode $value, public SourcePosition $position) {}
}
