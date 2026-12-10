<?php

declare(strict_types=1);

namespace App\Processes\Grammar;

use App\Shell\Enums\NodeType;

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
