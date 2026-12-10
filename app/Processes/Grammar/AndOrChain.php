<?php

declare(strict_types=1);

namespace App\Processes\Grammar;

use App\Processes\Grammar\Unparsed\UnparsedNode;
use App\Shell\Enums\NodeType;
use App\Shell\Enums\TokenType;

/**
 * An and-or chain part-way through: the node of what was read so far.
 *
 * @deprecated
 */
final readonly class AndOrChain
{
    public function __construct(public UnparsedNode $toParse, public int $node) {}

    public function isAtAndOr(): bool
    {
        $cursor = $this->toParse->cursor();

        return $cursor->is(TokenType::AndIf) || $cursor->is(TokenType::OrIf);
    }

    public function linkedBy(NodeType $type): AndOrLink
    {
        return new AndOrLink($this, $type);
    }
}
