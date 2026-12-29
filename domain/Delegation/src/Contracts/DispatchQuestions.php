<?php

declare(strict_types=1);

namespace Domain\Delegation\Contracts;

use App\Engine\Options\Option;
use Domain\Delegation\Dto\PlannedDispatch;

/**
 * What a part of the journal asks before child agents start, about what their input names of it.
 */
interface DispatchQuestions
{
    /**
     * The question about the dispatches; none when there is nothing to ask. One the dispatch will refuse is not asked
     * about.
     *
     * @param  list<PlannedDispatch>  $dispatches
     * @return Option<string>
     */
    public function questionFor(array $dispatches): Option;

    /**
     * A line about the dispatches that went through; none when there is nothing to add.
     *
     * @param  list<PlannedDispatch>  $dispatches
     * @return Option<string>
     */
    public function remarkFor(array $dispatches): Option;

    /**
     * Keeps the parent's answer to the question about the dispatches.
     *
     * @param  list<PlannedDispatch>  $dispatches
     * @param  string  $answer
     */
    public function keepAnswer(array $dispatches, string $answer): void;
}
