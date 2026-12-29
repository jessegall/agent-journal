<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a journal child agent has its own copy for: the inbox of its assignment, and the commit its parent stood on, which
 * it starts from; none for the newest commit there is once the copy is prepared.
 */
final class CheckoutAssignment extends JournalDto
{
    /**
     * @param  string  $assignmentInboxId
     * @param  Option<string>  $startCommit
     */
    public function __construct(
        public readonly string $assignmentInboxId,
        public readonly Option $startCommit = new None(),
    ) {}
}
