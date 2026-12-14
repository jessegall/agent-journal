<?php

declare(strict_types=1);

namespace Domain\Questions\Dtos;

use App\Engine\Data\JournalDto;
use PhpOption\Option;

/**
 * Where a question comes from: the subject of the run its asker works in, none outside a run. It goes on the event, and
 * is not stored.
 */
final class QuestionOrigin extends JournalDto
{
    /**
     * @param  Option<string>  $runSubject
     */
    public function __construct(public readonly Option $runSubject) {}
}
