<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Sessions\Contracts\RunSubjectResolver;
use Override;

/**
 * Gives a driver run of the test domain the id it works in as its subject, as the test domain has no chats.
 */
final readonly class BoxRunSubjectResolver implements RunSubjectResolver
{
    #[Override]
    public function subjectOf(string $recordId): string
    {
        return $recordId;
    }
}
