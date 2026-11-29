<?php

declare(strict_types=1);

namespace App\Api\Assignments\Concerns;

use App\Records\Contracts\RecordResolver;
use App\Support\AutoAssignmentInput;
use App\Support\CandidatesReference;
use App\Support\RecordReference;

/**
 * A call that sets the candidates an auto-assignment takes from and how many it keeps in hand.
 */
trait NamesAssignmentCandidates
{
    public function input(RecordResolver $records): AutoAssignmentInput
    {
        $ids = array_map(fn (string $name) => $records->identify(RecordReference::parse($name))->id, $this->records);
        $target = $this->target === null ? null : $records->identify(RecordReference::parse($this->target));

        return new AutoAssignmentInput($this->key(), CandidatesReference::from([
            'type' => $this->candidates,
            'target' => $target,
            'recordIds' => $ids,
        ]), $this->size);
    }
}
