<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Skills;

use App\Deprecated\Http\Pages\ListPage\Contracts\ItemSearch;

/**
 * Finds the skills whose key or description holds the words searched for, without regard to case.
 *
 * @implements ItemSearch<SkillItem>
 *
 * @deprecated
 */
final readonly class SkillSearch implements ItemSearch
{
    public function matches(mixed $item, string $words): bool
    {
        $text = "{$item->key} {$item->description}";

        $lowerText = mb_strtolower($text);
        $lowerWords = mb_strtolower($words);

        return str_contains($lowerText, $lowerWords);
    }
}
