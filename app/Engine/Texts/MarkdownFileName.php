<?php

declare(strict_types=1);

namespace App\Engine\Texts;

use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * Makes the name of a markdown file a text downloads as, from its title. The name is in letters, numbers and dashes.
 */
final readonly class MarkdownFileName
{
    /**
     * The name of a file whose title holds no letter or number.
     */
    private const string UNNAMED = 'file';

    /**
     * The name a title downloads under, such as release-notes.md, or file.md when the title holds no letter or number.
     */
    public static function of(string $title): string
    {
        $slug = Option::fromValue(Str::slug($title))->getOrElse(self::UNNAMED);

        return "{$slug}.md";
    }
}
