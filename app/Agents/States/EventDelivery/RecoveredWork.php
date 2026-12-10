<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\States\AgentStack;

/**
 * @deprecated
 */
final readonly class RecoveredWork
{
    /**
     * @param  list<StateEventResult>  $receipts
     */
    public function __construct(public AgentStack $stack, public array $receipts) {}
}
