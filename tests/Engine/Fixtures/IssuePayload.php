<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Data\JournalDto;
use App\Engine\Scripting\Attributes\Help;

/**
 * What a script reads as event when an issue is created.
 */
final class IssuePayload extends JournalDto
{
    public function __construct(
        #[Help('Test help: the id of the issue.')]
        public readonly string $issueId,
        #[Help('Test help: the title of the issue.')]
        public readonly string $title,
    ) {}
}
