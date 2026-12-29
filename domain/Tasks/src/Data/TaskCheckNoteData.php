<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Why the check command of a wait could not run, and whether a user has to act first.
 */
final class TaskCheckNoteData extends JournalData
{
    /**
     * @param  bool  $needsUser
     * @param  Option<string>  $problem  none when the command ran
     */
    public function __construct(
        public readonly bool $needsUser = false,
        public readonly Option $problem = new None(),
    ) {}
}
