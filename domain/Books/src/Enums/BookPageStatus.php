<?php

declare(strict_types=1);

namespace Domain\Books\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How far a page of a book is.
 */
enum BookPageStatus: string
{
    use ComparesSelf;

    /**
     * It only says what comes: its first line and its headings at most.
     */
    case Planned = 'planned';

    /**
     * Somebody is writing it, and goes on.
     */
    case Writing = 'writing';

    case Written = 'written';

    /**
     * How far a page with the text is when its writer does not say so.
     *
     * @param  Option<string>  $body
     * @return self
     */
    public static function ofBody(Option $body = new None()): self
    {
        if ($body->map(trim(...))->flatMap(Option::fromValue(...))->isEmpty()) {
            return self::Planned;
        }

        return self::Written;
    }
}
