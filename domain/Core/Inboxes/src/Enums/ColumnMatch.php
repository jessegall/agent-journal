<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Core\Inboxes\Contracts\MentionMatch;
use Domain\Core\Inboxes\Mentions\Matches\CloseText;
use Domain\Core\Inboxes\Mentions\Matches\ExactText;
use Domain\Core\Inboxes\Mentions\Matches\WholeNumber;

/**
 * How a message names a record by one of its columns.
 */
enum ColumnMatch
{
    use ComparesSelf;
    /**
     * By its whole number after the word for such a record, such as doc 12.
     */
    case Number;

    /**
     * By its name, small spelling mistakes allowed.
     */
    case CloseText;

    /**
     * By exactly its name, capitals, accents and punctuation aside.
     */
    case ExactText;

    /**
     * What finds the records by the column.
     *
     * @param  literal-string  $column
     * @return MentionMatch
     */
    public function on(string $column): MentionMatch
    {
        return match ($this) {
            self::Number => new WholeNumber($column),
            self::CloseText => new CloseText($column, percent: 85),
            self::ExactText => new ExactText($column),
        };
    }
}
