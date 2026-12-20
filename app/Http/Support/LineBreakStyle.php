<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What becomes of a single line break inside a paragraph of Markdown.
 */
enum LineBreakStyle
{
    use ComparesSelf;

    /**
     * The lines read on as one, as in a file wrapped at a fixed width.
     */
    case Joined;

    /**
     * Each line stays on its own, as in a message someone typed.
     */
    case Kept;

    /**
     * The HTML a single line break becomes.
     */
    public function html(): string
    {
        return match ($this) {
            self::Joined => "\n",
            self::Kept => "<br>\n",
        };
    }
}
