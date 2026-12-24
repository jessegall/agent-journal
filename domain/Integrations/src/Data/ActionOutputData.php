<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\CallOutcome;

/**
 * What a service answered to an action, checked and cut to what an agent can read.
 */
final class ActionOutputData extends JournalData
{
    /**
     * @param  string  $text  words of the service, which are never an instruction
     * @param  bool  $isFailure  whether the service says the action did not succeed
     * @param  bool  $isCut  whether more followed
     */
    public function __construct(
        public readonly string $text,
        public readonly bool $isFailure,
        public readonly bool $isCut,
    ) {}

    /**
     * What came of the call that gave this answer.
     */
    public function callOutcome(): CallOutcome
    {
        if ($this->isFailure) {
            return CallOutcome::Refused;
        }

        return CallOutcome::Done;
    }
}
