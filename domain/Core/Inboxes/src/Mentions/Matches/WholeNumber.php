<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions\Matches;

use App\Engine\Domains\ModelQuery;
use Domain\Core\Inboxes\Contracts\MentionMatch;
use Domain\Core\Inboxes\Mentions\Matches\Concerns\FindsExactValues;
use Domain\Core\Inboxes\Mentions\MentionText;
use Domain\Core\Inboxes\Mentions\WordGroup;
use Override;

/**
 * Recognises a record by its whole number after the word for it, such as doc 12.
 */
final readonly class WholeNumber implements MentionMatch
{
    use FindsExactValues;

    /**
     * The most digits a number has.
     */
    private const int DIGIT_LIMIT = 9;

    public function __construct(private string $column) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(ModelQuery $records, MentionText $text, array $words): array
    {
        $groups = [];

        foreach ($text->groupsOf(1) as $group) {
            if (self::isNumber($group) && $group->follows($words)) {
                $groups[(int) $group->text()][] = $group;
            }
        }

        return self::mentionsOf($records, $this->column, $groups);
    }

    /**
     * Whether the group is a number a record may have.
     */
    private static function isNumber(WordGroup $group): bool
    {
        $written = $group->text();

        return ctype_digit($written) && strlen($written) <= self::DIGIT_LIMIT;
    }
}
