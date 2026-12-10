<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\States\Data\StackTarget;

/**
 * The selected results for one target, in call order.
 *
 * @deprecated
 */
final readonly class StateEventResultList
{
    /**
     * @param  list<StateEventResult>  $listenerResults
     */
    public function __construct(public StackTarget $target, public array $listenerResults) {}

}
