<?php

declare(strict_types=1);

namespace Domain\Delegation\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Dto\DispatchedRecord;

/**
 * Hands the child agent of a dispatch what else its input names, given by the part of the journal that keeps it.
 */
interface DispatchExtension
{
    /**
     * The record the work is about; none when the input names nothing of this part. Refused when the parent may not
     * hand it over.
     *
     * @param  DispatchAgentData  $data
     * @param  Actor  $parent
     * @return Option<DispatchedRecord>
     */
    public function recordFor(DispatchAgentData $data, Actor $parent): Option;

    /**
     * Hands what the input names to the child agent, once it has its work.
     */
    public function handOver(DispatchAgentData $data, Actor $child): void;
}
