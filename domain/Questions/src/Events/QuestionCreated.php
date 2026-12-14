<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use PhpOption\Option;

/**
 * A question was created.
 */
final readonly class QuestionCreated implements QuestionEvent
{
    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  Option<string>  $runSubject  the subject of the run the question was asked in, such as its chat; none outside a run
     */
    public function __construct(public string $questionId, public int $number, public Option $runSubject) {}
}
