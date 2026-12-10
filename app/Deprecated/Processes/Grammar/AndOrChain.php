<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Processes\Grammar\Unparsed\UnparsedNode;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Processes\Grammar\AndOrLink;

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
