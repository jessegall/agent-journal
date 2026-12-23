<?php

declare(strict_types=1);

namespace Domain\Questions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\InboxSubject;

/**
 * Where a question comes from: the subject of the run its asker works in, none outside a run, and the chat it is shown
 * in when no user reads that one.
 */
final class QuestionOrigin extends JournalDto
{
    /**
     * @param  Option<string>  $runSubject
     * @param  Option<string>  $shownInboxId
     */
    public function __construct(
        public readonly Option $runSubject,
        public readonly Option $shownInboxId = new None(),
    ) {}

    /**
     * The inbox the asker works in; none outside a run or in a run of anything else.
     *
     * @return Option<string>
     */
    public function inboxId(): Option
    {
        return $this->runSubject->flatMap(InboxSubject::inboxIdOf(...));
    }
}
