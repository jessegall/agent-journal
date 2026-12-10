<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Work\StackWork;
use Generator;

/**
 * @deprecated
 */
final readonly class RecoveryOfferList implements StackWork
{
    /**
     * @param  Generator<int, AgentState|RecoveryOffer, bool, void>  $steps
     */
    public function __construct(public Generator $steps) {}

    public static function none(): self
    {
        return new self(self::emptySteps());
    }

    /**
     * @return Generator<int, AgentState|RecoveryOffer, bool, void>
     */
    private static function emptySteps(): Generator
    {
        yield from [];
    }
}
