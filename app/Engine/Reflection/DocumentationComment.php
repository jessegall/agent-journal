<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A declaration's doc comment as PHP's reflection gives it, false when it has none, read as an option.
 */
final readonly class DocumentationComment
{
    /**
     * The documentation comment, none when there is none.
     *
     * @param  string|false  $comment
     * @return Option<string>
     */
    public static function of(string|false $comment): Option
    {
        if ($comment === false) {
            return None::create();
        }

        return new Some($comment);
    }
}
