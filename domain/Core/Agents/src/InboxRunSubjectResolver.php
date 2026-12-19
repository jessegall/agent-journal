<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Sessions\Contracts\RunSubjectResolver;
use Override;

/**
 * Gives a driver run working in an inbox that inbox as its subject.
 */
final readonly class InboxRunSubjectResolver implements RunSubjectResolver
{
    #[Override]
    public function subjectOf(string $inboxId): string
    {
        return InboxSubject::of($inboxId);
    }
}
