<?php

declare(strict_types=1);

namespace App\Http\View\Skills;

use App\Http\Pages\ListPage\Contracts\ItemSearch;

/**
 * Finds the skills whose key or description holds the words searched for, without regard to case.
 *
 * @implements ItemSearch<SkillItem>
 */
final readonly class SkillSearch implements ItemSearch
{
    public function matches(mixed $item, string $words): bool
    {
        $text = "{$item->key} {$item->description}";

        return str_contains(mb_strtolower($text), mb_strtolower($words));
    }
}
