<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Processes\Grammar\AndOrChain;

/**
 * An and-or chain with its next && or || stepped past, waiting for the pipeline after it.
 *
 * @deprecated
 */
final readonly class AndOrLink
{
    public function __construct(public AndOrChain $chain, public NodeType $type) {}

    /**
     * The chain joined from the left with the pipeline read after the operator.
     */
    public function joinedWith(int $pipeline): AndOrChain
    {
        $left = $this->chain->node;
        $draft = $this->chain->toParse->draft();
        $joined = $draft->addAround($this->type, [$left, $pipeline]);

        return new AndOrChain($this->chain->toParse, $joined);
    }
}
