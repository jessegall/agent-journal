<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions\Matches;

use Domain\Core\Inboxes\Contracts\MentionMatch;
use Domain\Core\Inboxes\Mentions\Matches\Concerns\FindsExactValues;
use Domain\Core\Inboxes\Mentions\MentionText;
use Illuminate\Support\Str;
use Override;

/**
 * Recognises a record by its id, alone or in the address of its page.
 */
final readonly class RecordId implements MentionMatch
{
    use FindsExactValues;

    /**
     * {@inheritDoc}
     */
    #[Override]
    private static function groupsByValue(MentionText $text, array $words): array
    {
        $groups = [];

        foreach ($text->groupsOf(1) as $group) {
            if (Str::isUlid($group->text())) {
                $groups[$group->text()][] = $group;
            }
        }

        return $groups;
    }
}
